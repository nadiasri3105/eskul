<?php

namespace Tests\Feature;

use App\Livewire\ChartOfAccounts\Index;
use App\Models\ChartOfAccount;
use App\Services\AccountingService;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 3 Butir 1 (PRD F06) — Bagian B: perilaku Chart of Accounts.
 *
 * Cakupan: CRUD admin, keunikan kode, otorisasi khusus Admin
 * (rute dan aksi Livewire langsung), proteksi akun terpakai,
 * penguncian akun, saldo normal dihitung server, audit log,
 * dan idempotensi seeder.
 */
class ChartOfAccountTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // -------------------------------------------------------------------------
    // CRUD sebagai Admin
    // -------------------------------------------------------------------------

    public function test_admin_can_create_update_and_delete_unused_account(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        // Tambah
        Livewire::test(Index::class)
            ->set('code', '9-9000')
            ->set('name', 'Akun Uji')
            ->set('type', 'beban')
            ->call('save');

        $account = ChartOfAccount::where('code', '9-9000')->first();
        $this->assertNotNull($account);
        $this->assertSame('Akun Uji', $account->name);
        $this->assertSame('beban', $account->type);
        $this->assertSame('debit', $account->normal_balance);
        $this->assertTrue((bool) $account->is_active);

        // Ubah nama (akun belum terpakai, kode juga boleh berubah)
        Livewire::test(Index::class)
            ->call('edit', $account->id)
            ->set('name', 'Akun Uji Baru')
            ->call('save');

        $this->assertSame('Akun Uji Baru', $account->fresh()->name);

        // Hapus akun yang belum terpakai
        Livewire::test(Index::class)
            ->call('confirmDelete', $account->id)
            ->call('destroy');

        $this->assertNull(ChartOfAccount::find($account->id));
        $this->assertDatabaseMissing('chart_of_accounts', ['code' => '9-9000']);
    }

    // -------------------------------------------------------------------------
    // Kode unik
    // -------------------------------------------------------------------------

    public function test_duplicate_code_is_rejected_and_own_code_allowed_on_update(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $existing = ChartOfAccount::create([
            'code' => '1-1300', 'name' => 'Piutang Lain', 'type' => 'aset',
            'normal_balance' => 'debit', 'is_active' => true,
        ]);

        // Duplikat ditolak
        Livewire::test(Index::class)
            ->set('code', '1-1300')
            ->set('name', 'Duplikat')
            ->set('type', 'aset')
            ->call('save')
            ->assertHasErrors('code');

        $this->assertSame(1, ChartOfAccount::where('code', '1-1300')->count());

        // Ubah dengan kode sendiri lolos
        Livewire::test(Index::class)
            ->call('edit', $existing->id)
            ->set('name', 'Piutang Lain-lain')
            ->set('type', 'aset')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Piutang Lain-lain', $existing->fresh()->name);
    }

    // -------------------------------------------------------------------------
    // Otorisasi: hanya Admin
    // -------------------------------------------------------------------------

    public function test_non_admin_roles_get_403_on_route(): void
    {
        $s = $this->setUpSchool();

        foreach (['bendahara', 'kepala', 'waliUser'] as $key) {
            $this->actingAs($s[$key])
                ->get(route('chart-of-accounts.index'))
                ->assertForbidden();
        }
    }

    public function test_non_admin_roles_cannot_run_livewire_actions(): void
    {
        $s = $this->setUpSchool();

        // Komponen dimuat sah sebagai Admin, lalu sesi berganti peran lain.
        // Komponen baru per peran: request Livewire sebelumnya berakhir 403
        // sehingga instance lama tidak dipakai ulang.
        foreach (['bendahara' => 1, 'kepala' => 2, 'waliUser' => 3] as $key => $i) {
            $this->actingAs($s['admin']);

            $component = Livewire::test(Index::class)
                ->set('code', '9-910'.$i)
                ->set('name', 'Akun Terlarang')
                ->set('type', 'beban');

            $countBefore = ChartOfAccount::count();
            $this->actingAs($s[$key]);

            $component->call('save')->assertStatus(403);

            $this->assertSame($countBefore, ChartOfAccount::count());
            $this->assertDatabaseMissing('chart_of_accounts', ['code' => '9-910'.$i]);

            // Aksi destroy langsung juga ditolak
            $account = ChartOfAccount::create([
                'code' => '9-920'.$i, 'name' => 'Sasaran Hapus', 'type' => 'beban',
                'normal_balance' => 'debit', 'is_active' => true,
            ]);

            $this->actingAs($s['admin']);
            $deleteComponent = Livewire::test(Index::class)
                ->call('confirmDelete', $account->id);

            $this->actingAs($s[$key]);
            $deleteComponent->call('destroy')->assertStatus(403);

            $this->assertNotNull(ChartOfAccount::find($account->id));
        }

        // Mount langsung sebagai peran lain juga 403.
        foreach (['bendahara', 'kepala', 'waliUser'] as $key) {
            $this->actingAs($s[$key]);
            Livewire::test(Index::class)->assertStatus(403);
        }
    }

    // -------------------------------------------------------------------------
    // Akun terpakai di jurnal / transaksi (data nyata: transaksi + jurnal)
    // -------------------------------------------------------------------------

    /**
     * Akun dipakai transaksi DRAFT sebagai akun kredit: tidak boleh
     * dihapus, status aktif boleh diubah, dan bisa dihapus lagi
     * setelah transaksi draftnya dihapus.
     */
    public function test_used_account_cannot_be_deleted_but_can_be_toggled(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $kas = ChartOfAccount::create([
            'code' => '1-1100', 'name' => 'Kas di Bendahara', 'type' => 'aset',
            'normal_balance' => 'debit', 'is_active' => true,
        ]);
        $account = ChartOfAccount::create([
            'code' => '4-4200', 'name' => 'Pendapatan Donasi', 'type' => 'pendapatan',
            'normal_balance' => 'kredit', 'is_active' => true,
        ]);

        $service = app(AccountingService::class);
        $transaction = null;

        try {
            $transaction = $service->create([
                'transaction_type' => 'umum',
                'transaction_date' => '2026-12-10',
                'description' => 'Penerimaan donasi uji',
                'amount' => 150000,
                'debit_account_id' => $kas->id,
                'credit_account_id' => $account->id,
            ], $s['bendahara']);

            // Akun terpakai transaksi draft (debit maupun kredit)
            $this->assertTrue($account->isUsed());
            $this->assertTrue($kas->isUsed());

            // Hapus ditolak, data tetap ada
            Livewire::test(Index::class)
                ->call('confirmDelete', $account->id)
                ->call('destroy');

            $this->assertNotNull(ChartOfAccount::find($account->id));
            $this->assertDatabaseHas('chart_of_accounts', ['id' => $account->id]);

            // Toggle status tetap boleh untuk akun terpakai
            Livewire::test(Index::class)
                ->call('toggle', $account->id);

            $this->assertFalse((bool) $account->fresh()->is_active);
        } finally {
            if ($transaction?->exists) {
                DB::table('transactions')->where('id', $transaction->id)->delete();
            }
        }
    }

    /**
     * Setelah transaksi draft dihapus, akun yang tadinya terpakai
     * bisa dihapus kembali (isUsed kembali false).
     */
    public function test_used_account_deletable_again_after_draft_transaction_deleted(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $kas = ChartOfAccount::create([
            'code' => '1-1100', 'name' => 'Kas di Bendahara', 'type' => 'aset',
            'normal_balance' => 'debit', 'is_active' => true,
        ]);
        $account = ChartOfAccount::create([
            'code' => '4-4210', 'name' => 'Pendapatan Donasi Uji', 'type' => 'pendapatan',
            'normal_balance' => 'kredit', 'is_active' => true,
        ]);

        $service = app(AccountingService::class);
        $transaction = null;

        try {
            $transaction = $service->create([
                'transaction_type' => 'umum',
                'transaction_date' => '2026-12-11',
                'description' => 'Penerimaan donasi uji',
                'amount' => 100000,
                'debit_account_id' => $kas->id,
                'credit_account_id' => $account->id,
            ], $s['bendahara']);

            $this->assertTrue($account->isUsed());

            // Hapus akun ditolak selama draft masih ada
            Livewire::test(Index::class)
                ->call('confirmDelete', $account->id)
                ->call('destroy');

            $this->assertNotNull(ChartOfAccount::find($account->id));

            // Draft dihapus lewat service (draft boleh dihapus)
            $service->delete($transaction, $s['bendahara']);

            $this->assertFalse($account->fresh()->isUsed());
            $this->assertFalse($kas->fresh()->isUsed());

            // Sekarang akun bisa dihapus
            Livewire::test(Index::class)
                ->call('confirmDelete', $account->id)
                ->call('destroy');

            $this->assertNull(ChartOfAccount::find($account->id));
            $this->assertDatabaseMissing('chart_of_accounts', ['code' => '4-4210']);
        } finally {
            if ($transaction?->exists) {
                DB::table('transactions')->where('id', $transaction->id)->delete();
            }
        }
    }

    /**
     * Akun terpakai jurnal POSTED: kode, tipe, dan saldo normal
     * terkunci; hanya nama (dan status) yang boleh diubah.
     */
    public function test_locked_account_cannot_change_code_or_type_but_name_is_allowed(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $kas = ChartOfAccount::create([
            'code' => '1-1100', 'name' => 'Kas di Bendahara', 'type' => 'aset',
            'normal_balance' => 'debit', 'is_active' => true,
        ]);
        $account = ChartOfAccount::create([
            'code' => '1-1400', 'name' => 'Perlengkapan', 'type' => 'aset',
            'normal_balance' => 'debit', 'is_active' => true,
        ]);

        $service = app(AccountingService::class);
        $transaction = null;

        try {
            // Transaksi posted: jurnal dan baris jurnal nyata dibuat.
            $transaction = $service->create([
                'transaction_type' => 'umum',
                'transaction_date' => '2026-12-12',
                'description' => 'Pembelian perlengkapan',
                'amount' => 50000,
                'debit_account_id' => $account->id,
                'credit_account_id' => $kas->id,
            ], $s['bendahara']);

            $service->post($transaction, $s['bendahara']);

            $this->assertTrue($account->fresh()->isUsed());
            $this->assertTrue($account->fresh()->isLocked());

            // Ubah kode ditolak
            Livewire::test(Index::class)
                ->call('edit', $account->id)
                ->set('code', '1-9900')
                ->set('type', 'aset')
                ->set('name', 'Perlengkapan')
                ->call('save')
                ->assertHasErrors('code');

            $this->assertSame('1-1400', $account->fresh()->code);

            // Ubah tipe ditolak (saldo normal ikut berubah)
            Livewire::test(Index::class)
                ->call('edit', $account->id)
                ->set('code', '1-1400')
                ->set('type', 'beban')
                ->set('name', 'Perlengkapan')
                ->call('save')
                ->assertHasErrors('code');

            $this->assertSame('aset', $account->fresh()->type);
            $this->assertSame('debit', $account->fresh()->normal_balance);

            // Ubah nama berhasil
            Livewire::test(Index::class)
                ->call('edit', $account->id)
                ->set('code', '1-1400')
                ->set('type', 'aset')
                ->set('name', 'Perlengkapan Kantor')
                ->call('save')
                ->assertHasNoErrors();

            $fresh = $account->fresh();
            $this->assertSame('Perlengkapan Kantor', $fresh->name);
            $this->assertSame('1-1400', $fresh->code);
            $this->assertSame('aset', $fresh->type);
        } finally {
            // Posted tidak boleh lewat model (guard); hapus langsung
            // per tabel: journal_entries ikut ter-cascade ke barisnya.
            if ($transaction?->exists) {
                DB::table('transactions')->where('id', $transaction->id)->delete();
            }
        }
    }

    // -------------------------------------------------------------------------
    // Saldo normal dihitung server
    // -------------------------------------------------------------------------

    public function test_normal_balance_follows_type_even_if_client_sends_other_value(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        // Client mencoba kirim saldo normal salah (debit untuk pendapatan)
        Livewire::test(Index::class)
            ->set('code', '4-4300')
            ->set('name', 'Pendapatan Bunga')
            ->set('type', 'pendapatan')
            ->set('normal_balance', 'debit')
            ->call('save');

        $account = ChartOfAccount::where('code', '4-4300')->first();
        $this->assertNotNull($account);
        $this->assertSame('kredit', $account->normal_balance);

        // Ubah tipe akun (belum terpakai): saldo normal ikut tipe baru
        Livewire::test(Index::class)
            ->call('edit', $account->id)
            ->set('code', '4-4300')
            ->set('name', 'Pendapatan Bunga')
            ->set('type', 'aset')
            ->set('normal_balance', 'kredit')
            ->call('save');

        $this->assertSame('debit', $account->fresh()->normal_balance);
    }

    // -------------------------------------------------------------------------
    // Audit log
    // -------------------------------------------------------------------------

    public function test_audit_logs_recorded_for_create_update_and_toggle(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        // Create
        Livewire::test(Index::class)
            ->set('code', '5-5500')
            ->set('name', 'Beban Internet')
            ->set('type', 'beban')
            ->call('save');

        $account = ChartOfAccount::where('code', '5-5500')->firstOrFail();

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'create_account',
            'subject_type' => 'ChartOfAccount',
            'subject_id' => $account->id,
            'user_id' => $s['admin']->id,
        ]);

        // Update
        Livewire::test(Index::class)
            ->call('edit', $account->id)
            ->set('name', 'Beban Internet dan Telepon')
            ->call('save');

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'update_account',
            'subject_id' => $account->id,
            'user_id' => $s['admin']->id,
        ]);

        // Toggle
        Livewire::test(Index::class)
            ->call('toggle', $account->id);

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'toggle_account_status',
            'subject_id' => $account->id,
            'user_id' => $s['admin']->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // Seeder idempoten
    // -------------------------------------------------------------------------

    public function test_seeder_is_idempotent(): void
    {
        $s = $this->setUpSchool();

        $seeder = new ChartOfAccountsSeeder;
        $seeder->run();
        $seeder->run();

        $this->assertSame(12, ChartOfAccount::count());

        $duplicates = ChartOfAccount::query()
            ->select('code', DB::raw('COUNT(*) as total'))
            ->groupBy('code')
            ->having('total', '>', 1)
            ->get();

        $this->assertCount(0, $duplicates);

        // Setiap akun terisi lengkap dengan saldo normal sesuai tipe
        foreach (ChartOfAccount::all() as $account) {
            $expected = ChartOfAccount::normalBalanceFor($account->type)->value;
            $this->assertSame($expected, $account->normal_balance, 'Kode '.$account->code.' saldo normal tidak sesuai tipe.');
        }
    }
}

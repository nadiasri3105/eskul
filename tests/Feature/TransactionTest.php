<?php

namespace Tests\Feature;

use App\Enums\TransactionStatus;
use App\Livewire\Journals\Index as JournalsIndex;
use App\Livewire\Ledger\Index as LedgerIndex;
use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\ChartOfAccount;
use App\Models\Transaction;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 3 Butir 2 Bagian B (PRD F09 dan F10) — halaman Input Transaksi,
 * Jurnal Umum, dan Buku Besar.
 *
 * Cakupan: akses role bendahara (rute, mount, aksi langsung), CRUD draft
 * lewat Livewire, posting menghasilkan jurnal seimbang dan terkunci,
 * akun nonaktif tidak muncul di pilihan dan ditolak backend, label
 * "Akun Debit", saldo buku besar (debit/kredit normal, draft tidak
 * dihitung), dan audit trail.
 */
class TransactionTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    protected array $routes = ['transactions.index', 'journals.index', 'ledger.index'];

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    protected function makeAccount(string $code, string $name, string $type, string $normalBalance, bool $active = true): ChartOfAccount
    {
        return ChartOfAccount::create([
            'code' => $code, 'name' => $name, 'type' => $type,
            'normal_balance' => $normalBalance, 'is_active' => $active,
        ]);
    }

    /**
     * Akun dasar: kas (aset, debit normal) dan pendapatan (kredit normal).
     *
     * @return array<string, ChartOfAccount>
     */
    protected function baseAccounts(): array
    {
        return [
            'kas' => $this->makeAccount('1-1100', 'Kas di Bendahara', 'aset', 'debit'),
            'pendapatan' => $this->makeAccount('4-4100', 'Pendapatan SPP', 'pendapatan', 'kredit'),
            'beban' => $this->makeAccount('5-5100', 'Beban Operasional', 'beban', 'debit'),
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, ChartOfAccount>}
     */
    protected function formData(array $accounts, array $overrides = []): array
    {
        return array_merge([
            'transaction_date' => '2026-12-10',
            'description' => 'Penerimaan uang kas',
            'amount' => '150000',
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $overrides);
    }

    /**
     * Mount komponen Input Transaksi sebagai bendahara dan isi form.
     */
    protected function mountedForm(array $accounts, array $overrides = [])
    {
        $data = $this->formData($accounts, $overrides);

        return Livewire::test(TransactionsIndex::class)
            ->set('transaction_date', $data['transaction_date'])
            ->set('description', $data['description'])
            ->set('amount', $data['amount'])
            ->set('debit_account_id', (string) $data['debit_account_id'])
            ->set('credit_account_id', (string) $data['credit_account_id']);
    }

    // -------------------------------------------------------------------------
    // Akses role
    // -------------------------------------------------------------------------

    public function test_bendahara_can_access_three_pages(): void
    {
        $s = $this->setUpSchool();

        foreach ($this->routes as $routeName) {
            $this->actingAs($s['bendahara'])
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_other_roles_forbidden_on_routes(): void
    {
        $s = $this->setUpSchool();

        foreach ([$s['admin'], $s['kepala'], $s['waliUser']] as $user) {
            foreach ($this->routes as $routeName) {
                $this->actingAs($user)
                    ->get(route($routeName))
                    ->assertForbidden();
            }
        }
    }

    public function test_other_roles_forbidden_on_mount(): void
    {
        $s = $this->setUpSchool();

        $components = [TransactionsIndex::class, JournalsIndex::class, LedgerIndex::class];

        foreach ([$s['admin'], $s['kepala'], $s['waliUser']] as $user) {
            $this->actingAs($user);

            foreach ($components as $component) {
                Livewire::test($component)->assertStatus(403);
            }
        }
    }

    /**
     * Aksi Livewire yang dipanggil langsung ditolak: komponen dimuat
     * sah sebagai bendahara, sesi berganti ke role lain, lalu aksi
     * dipanggil — 403 dan tidak ada perubahan data.
     *
     * Pola komponen baru per peran (sama seperti
     * ChartOfAccountTest::test_non_admin_roles_cannot_run_livewire_actions):
     * request Livewire sebelumnya berakhir 403 sehingga instance lama
     * tidak bisa dipakai ulang.
     */
    public function test_other_roles_cannot_run_actions_directly(): void
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();

        // Satu draft sebagai sasaran aksi; tidak pernah berubah karena
        // semua aksi oleh role lain ditolak.
        $draft = app(AccountingService::class)->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-10',
            'description' => 'Draft sasaran aksi',
            'amount' => 10000,
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $s['bendahara']);

        $this->assertSame(1, Transaction::count());

        foreach (['admin', 'kepala', 'waliUser'] as $key) {
            // Aksi save (buat/ubah) langsung
            $this->actingAs($s['bendahara']);
            $form = Livewire::test(TransactionsIndex::class)
                ->set('transaction_date', '2026-12-11')
                ->set('description', 'Transaksi terlarang')
                ->set('amount', '150000')
                ->set('debit_account_id', (string) $accounts['kas']->id)
                ->set('credit_account_id', (string) $accounts['pendapatan']->id);

            $this->actingAs($s[$key]);
            $form->call('save')->assertStatus(403);

            $this->assertSame(1, Transaction::count());
            $this->assertDatabaseMissing('transactions', ['description' => 'Transaksi terlarang']);

            // Aksi edit langsung
            $this->actingAs($s['bendahara']);
            $editComponent = Livewire::test(TransactionsIndex::class);

            $this->actingAs($s[$key]);
            $editComponent->call('edit', $draft->id)->assertStatus(403);

            // Aksi destroy langsung
            $this->actingAs($s['bendahara']);
            $deleteComponent = Livewire::test(TransactionsIndex::class)
                ->call('confirmDelete', $draft->id);

            $this->actingAs($s[$key]);
            $deleteComponent->call('destroy')->assertStatus(403);
            $this->assertNotNull(Transaction::find($draft->id));

            // Aksi post langsung
            $this->actingAs($s['bendahara']);
            $postComponent = Livewire::test(TransactionsIndex::class)
                ->call('confirmPost', $draft->id);

            $this->actingAs($s[$key]);
            $postComponent->call('post')->assertStatus(403);

            $this->assertSame(TransactionStatus::Draft, $draft->fresh()->status);
            $this->assertSame(0, $draft->journalEntry()->count());
        }
    }

    // -------------------------------------------------------------------------
    // Draft: buat, ubah, hapus
    // -------------------------------------------------------------------------

    public function test_bendahara_can_create_update_and_delete_draft(): void
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();
        $this->actingAs($s['bendahara']);

        // Buat draft
        $this->mountedForm($accounts)
            ->call('save')
            ->assertDispatched('notify');

        $transaction = Transaction::first();
        $this->assertNotNull($transaction);
        $this->assertSame(TransactionStatus::Draft, $transaction->status);
        $this->assertSame('umum', $transaction->transaction_type);
        $this->assertSame('BKT-202612-000001', $transaction->transaction_number);
        $this->assertEquals('150000.00', (string) $transaction->amount);

        // Ubah draft
        Livewire::test(TransactionsIndex::class)
            ->call('edit', $transaction->id)
            ->assertSet('editingId', $transaction->id)
            ->set('description', 'Penerimaan diperbarui')
            ->set('amount', '200000')
            ->call('save');

        $this->assertSame('Penerimaan diperbarui', $transaction->fresh()->description);
        $this->assertEquals('200000.00', (string) $transaction->fresh()->amount);

        // Hapus draft
        Livewire::test(TransactionsIndex::class)
            ->call('confirmDelete', $transaction->id)
            ->call('destroy');

        $this->assertNull(Transaction::find($transaction->id));

        // Audit tercatat untuk buat dan hapus
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'create_transaction',
            'subject_id' => $transaction->id,
            'user_id' => $s['bendahara']->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'delete_transaction',
            'subject_id' => $transaction->id,
            'user_id' => $s['bendahara']->id,
        ]);
    }

    public function test_validation_errors_shown_in_indonesian(): void
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();
        $this->actingAs($s['bendahara']);

        // Pesan wajib-isi / nominal nol (validasi komponen)
        Livewire::test(TransactionsIndex::class)
            ->set('transaction_date', '2026-12-10')
            ->set('description', '')
            ->set('amount', '0')
            ->set('debit_account_id', (string) $accounts['kas']->id)
            ->set('credit_account_id', (string) $accounts['kas']->id)
            ->call('save')
            ->assertHasErrors(['description', 'amount'])
            ->assertSee('Keterangan wajib diisi.')
            ->assertSee('Nominal harus lebih besar dari nol.');

        $this->assertSame(0, Transaction::count());

        // Akun debit = akun kredit (ditolak AccountingService)
        Livewire::test(TransactionsIndex::class)
            ->set('transaction_date', '2026-12-10')
            ->set('description', 'Uji akun sama')
            ->set('amount', '100000')
            ->set('debit_account_id', (string) $accounts['kas']->id)
            ->set('credit_account_id', (string) $accounts['kas']->id)
            ->call('save')
            ->assertHasErrors(['credit_account_id'])
            ->assertSee('Akun debit dan akun kredit tidak boleh sama.');

        $this->assertSame(0, Transaction::count());
    }

    public function test_akun_debit_label_present_in_form(): void
    {
        $s = $this->setUpSchool();
        $this->baseAccounts();
        $this->actingAs($s['bendahara']);

        Livewire::test(TransactionsIndex::class)
            ->assertSee('Akun Debit')
            ->assertSee('Akun Kredit');
    }

    // -------------------------------------------------------------------------
    // Posting
    // -------------------------------------------------------------------------

    public function test_posting_via_livewire_creates_balanced_journal_and_locks_transaction(): void
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();
        $this->actingAs($s['bendahara']);

        $this->mountedForm($accounts)->call('save');

        $transaction = Transaction::first();

        Livewire::test(TransactionsIndex::class)
            ->call('confirmPost', $transaction->id)
            ->call('post')
            ->assertDispatched('notify');

        $transaction = $transaction->fresh();
        $this->assertSame(TransactionStatus::Posted, $transaction->status);

        // Jurnal dua baris seimbang
        $entry = $transaction->journalEntry;
        $this->assertNotNull($entry);
        $lines = $entry->lines()->get();
        $this->assertCount(2, $lines);

        $debitLine = $lines->firstWhere('debit', '>', 0);
        $creditLine = $lines->firstWhere('credit', '>', 0);
        $this->assertEquals($accounts['kas']->id, $debitLine->chart_of_account_id);
        $this->assertEquals($accounts['pendapatan']->id, $creditLine->chart_of_account_id);
        $this->assertSame(0, bccomp($entry->totalDebit(), $entry->totalCredit(), 2));

        // Tidak bisa diubah atau dihapus lagi via service
        $service = app(AccountingService::class);

        try {
            $service->update($transaction, $this->formData($accounts), $s['bendahara']);
            $this->fail('Ubah transaksi posted seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diposting', $e->getMessage());
        }

        try {
            $service->delete($transaction, $s['bendahara']);
            $this->fail('Hapus transaksi posted seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diposting', $e->getMessage());
        }

        // Tidak bisa diubah lewat aksi Livewire (aksi save dengan
        // editingId posted → ditolak, deskripsi tidak berubah)
        Livewire::test(TransactionsIndex::class)
            ->set('editingId', $transaction->id)
            ->set('transaction_date', '2026-12-10')
            ->set('description', 'Coba ubah posted')
            ->set('amount', '999999')
            ->set('debit_account_id', (string) $accounts['kas']->id)
            ->set('credit_account_id', (string) $accounts['pendapatan']->id)
            ->call('save');

        $this->assertSame('Penerimaan uang kas', $transaction->fresh()->description);

        // Posting kedua kali ditolak
        try {
            $service->post($transaction->fresh(), $s['bendahara']);
            $this->fail('Posting kedua seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diposting', $e->getMessage());
        }

        $this->assertSame(1, DB::table('journal_entries')->where('transaction_id', $transaction->id)->count());

        // Audit posting
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'post_transaction',
            'subject_id' => $transaction->id,
            'user_id' => $s['bendahara']->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // Akun nonaktif
    // -------------------------------------------------------------------------

    public function test_inactive_account_not_offered_and_rejected_in_backend(): void
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();
        $inactive = $this->makeAccount('2-2200', 'Akun Nonaktif Uji', 'kewajiban', 'kredit', false);
        $this->actingAs($s['bendahara']);

        // Tidak muncul di pilihan akun (dropdown form)
        Livewire::test(TransactionsIndex::class)
            ->assertDontSee('Akun Nonaktif Uji');

        // Ditolak di backend (service)
        try {
            app(AccountingService::class)->create([
                'transaction_type' => 'umum',
                'transaction_date' => '2026-12-10',
                'description' => 'Uji akun nonaktif',
                'amount' => 1000,
                'debit_account_id' => $inactive->id,
                'credit_account_id' => $accounts['pendapatan']->id,
            ], $s['bendahara']);
            $this->fail('Akun nonaktif seharusnya ditolak di backend.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('debit_account_id', $e->errors());
        }

        $this->assertSame(0, Transaction::count());
    }

    // -------------------------------------------------------------------------
    // Buku besar
    // -------------------------------------------------------------------------

    public function test_ledger_balances_for_debit_and_credit_normal_accounts_and_draft_excluded(): void
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();
        $service = app(AccountingService::class);
        $this->actingAs($s['bendahara']);

        // t1: 100.000 (05 Des) — posted
        $t1 = $service->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-05',
            'description' => 'Penerimaan awal',
            'amount' => 100000,
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $s['bendahara']);
        $service->post($t1, $s['bendahara']);

        // t2: 50.000 (20 Des) — posted
        $t2 = $service->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-20',
            'description' => 'Penerimaan kedua',
            'amount' => 50000,
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $s['bendahara']);
        $service->post($t2, $s['bendahara']);

        // t3: 30.000 (25 Des) — draft, TIDAK diposting (tidak boleh dihitung)
        $service->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-25',
            'description' => 'Draft belum diposting',
            'amount' => 30000,
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $s['bendahara']);

        $this->actingAs($s['bendahara']);

        // Buku besar KAS (debit normal), periode 10–31 Des:
        // saldo awal 100.000 (t1), mutasi t2 50.000, saldo akhir 150.000.
        Livewire::test(LedgerIndex::class)
            ->set('accountId', (string) $accounts['kas']->id)
            ->set('dateFrom', '2026-12-10')
            ->set('dateTo', '2026-12-31')
            ->assertSee('Kas di Bendahara')
            ->assertSee('Rp 100.000')   // saldo awal
            ->assertSee('Rp 150.000')  // saldo berjalan & akhir
            ->assertDontSee('Rp 180.000') // draft t3 tidak dihitung
            ->assertDontSee('Draft belum diposting');

        // Buku besar PENDAPATAN (kredit normal): saldo awal 100.000,
        // mutasi kredit 50.000, saldo akhir 150.000.
        Livewire::test(LedgerIndex::class)
            ->set('accountId', (string) $accounts['pendapatan']->id)
            ->set('dateFrom', '2026-12-10')
            ->set('dateTo', '2026-12-31')
            ->assertSee('Pendapatan SPP')
            ->assertSee('Rp 100.000')
            ->assertSee('Rp 150.000')
            ->assertDontSee('Rp 180.000');
    }

    public function test_journals_page_lists_posted_entries_with_proof_numbers(): void
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();
        $service = app(AccountingService::class);
        $this->actingAs($s['bendahara']);

        $t1 = $service->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-05',
            'description' => 'Penerimaan awal',
            'amount' => 100000,
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $s['bendahara']);
        $service->post($t1, $s['bendahara']);

        // Draft tidak muncul di jurnal
        $service->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-06',
            'description' => 'Draft tidak tampil',
            'amount' => 1000,
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $s['bendahara']);

        Livewire::test(JournalsIndex::class)
            ->set('dateFrom', '2026-12-01')
            ->set('dateTo', '2026-12-31')
            ->assertSee($t1->transaction_number)
            ->assertSee('Kas di Bendahara')
            ->assertSee('Pendapatan SPP')
            ->assertDontSee('Draft tidak tampil');
    }
}

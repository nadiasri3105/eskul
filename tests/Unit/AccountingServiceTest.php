<?php

namespace Tests\Unit;

use App\Enums\TransactionStatus;
use App\Models\ChartOfAccount;
use App\Models\Transaction;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 3 Butir 2 (PRD F09 dan F10) â€” Bagian A: AccountingService.
 *
 * Test unit memakai TestCase Laravel + database test (SQLite) karena
 * service bekerja langsung dengan DB (transaksi, kunci baris, jurnal).
 *
 * Cakupan: pembuatan draft + nomor bukti per bulan, perubahan draft
 * (regenerasi nomor saat pindah bulan), posting (jurnal dua baris
 * seimbang, cek ulang nominal/akun, penolakan posting ganda),
 * penghapusan draft, guard status posted di model, dan audit trail.
 */
class AccountingServiceTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    protected AccountingService $service;

    /** Data setup sekolah terakhir dari createDraft(). */
    protected array $lastSetup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AccountingService::class);
    }

    // -----------------------------------------------------------------
    // Helper
    // -----------------------------------------------------------------

    protected function makeAccount(string $code, string $name, string $type, string $normalBalance): ChartOfAccount
    {
        return ChartOfAccount::create([
            'code' => $code, 'name' => $name, 'type' => $type,
            'normal_balance' => $normalBalance, 'is_active' => true,
        ]);
    }

    protected function baseAccounts(): array
    {
        return [
            'kas' => $this->makeAccount('1-1100', 'Kas di Bendahara', 'aset', 'debit'),
            'pendapatan' => $this->makeAccount('4-4100', 'Pendapatan SPP', 'pendapatan', 'kredit'),
            'perlengkapan' => $this->makeAccount('1-1400', 'Perlengkapan', 'aset', 'debit'),
        ];
    }

    protected function createDraft(array $overrides = []): Transaction
    {
        $s = $this->setUpSchool();
        $accounts = $this->baseAccounts();

        $data = array_merge([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-10',
            'description' => 'Transaksi uji',
            'amount' => 150000,
            'debit_account_id' => $accounts['kas']->id,
            'credit_account_id' => $accounts['pendapatan']->id,
        ], $overrides);

        $transaction = $this->service->create($data, $s['bendahara']);
        $this->lastSetup = $s;

        return $transaction;
    }

    // -----------------------------------------------------------------
    // Create + nomor bukti
    // -----------------------------------------------------------------

    public function test_create_draft_transaction_with_sequential_number_and_audit(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        $expectedPrefix = 'BKT-202612-';
        $this->assertSame($expectedPrefix.'000001', $transaction->transaction_number);
        $this->assertSame(TransactionStatus::Draft, $transaction->status);
        $this->assertEquals($s['bendahara']->id, $transaction->created_by);

        // Nomor kedua di bulan sama berurut
        $second = $this->service->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-20',
            'description' => 'Transaksi kedua',
            'amount' => 50000,
            'debit_account_id' => $transaction->debit_account_id,
            'credit_account_id' => $transaction->credit_account_id,
        ], $s['bendahara']);

        $this->assertSame($expectedPrefix.'000002', $second->transaction_number);

        // Bulan berbeda: urutan mulai dari 1 lagi
        $other = $this->service->create([
            'transaction_type' => 'umum',
            'transaction_date' => '2027-01-05',
            'description' => 'Transaksi tahun baru',
            'amount' => 75000,
            'debit_account_id' => $transaction->debit_account_id,
            'credit_account_id' => $transaction->credit_account_id,
        ], $s['bendahara']);

        $this->assertSame('BKT-202701-000001', $other->transaction_number);

        // Audit: nomor bukti, nominal, pelaku
        $log = DB::table('activity_logs')
            ->where('activity', 'create_transaction')
            ->where('subject_id', $transaction->id)
            ->first();

        $this->assertNotNull($log);
        $this->assertStringContainsString($transaction->transaction_number, (string) $log->description);
        $this->assertStringContainsString('150.000', (string) $log->description);
        $this->assertStringContainsString($s['bendahara']->name, (string) $log->description);
    }

    public function test_create_rejects_zero_amount_same_account_and_inactive_account(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        $base = [
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-11',
            'description' => 'Uji validasi',
            'debit_account_id' => $transaction->debit_account_id,
            'credit_account_id' => $transaction->credit_account_id,
        ];

        // Nominal nol
        try {
            $this->service->create($base + ['amount' => 0], $s['bendahara']);
            $this->fail('Nominal nol seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        // Akun debit = akun kredit
        // (array_merge, bukan +, agar penimpaan debit benar-benar diterapkan)
        try {
            $this->service->create(array_merge($base, [
                'amount' => 1000,
                'debit_account_id' => $transaction->credit_account_id,
            ]), $s['bendahara']);
            $this->fail('Akun debit sama dengan kredit seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('credit_account_id', $e->errors());
        }

        // Akun tidak aktif
        $inactive = $this->makeAccount('5-5100', 'Beban Uji Nonaktif', 'beban', 'debit');
        $inactive->is_active = false;
        $inactive->save();

        try {
            $this->service->create(array_merge($base, [
                'amount' => 1000,
                'debit_account_id' => $inactive->id,
            ]), $s['bendahara']);
            $this->fail('Akun tidak aktif seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('debit_account_id', $e->errors());
        }
    }

    // -----------------------------------------------------------------
    // Update draft
    // -----------------------------------------------------------------

    public function test_update_draft_regenerates_number_when_month_changes(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        // Bulan sama: nomor tetap
        $updated = $this->service->update($transaction, [
            'transaction_type' => 'umum',
            'transaction_date' => '2026-12-25',
            'description' => 'Deskripsi baru',
            'amount' => 200000,
            'debit_account_id' => $transaction->debit_account_id,
            'credit_account_id' => $transaction->credit_account_id,
        ], $s['bendahara']);

        $this->assertSame('BKT-202612-000001', $updated->transaction_number);
        $this->assertSame(200000.00, (float) $updated->amount);

        // Pindah bulan: nomor dibuat ulang sesuai bulan baru
        $updated = $this->service->update($updated, [
            'transaction_type' => 'umum',
            'transaction_date' => '2027-02-01',
            'description' => 'Pindah bulan',
            'amount' => 200000,
            'debit_account_id' => $transaction->debit_account_id,
            'credit_account_id' => $transaction->credit_account_id,
        ], $s['bendahara']);

        $this->assertSame('BKT-202702-000001', $updated->transaction_number);

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'update_transaction',
            'subject_id' => $transaction->id,
            'user_id' => $s['bendahara']->id,
        ]);
    }

    public function test_update_rejects_same_debit_and_credit_account(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        try {
            $this->service->update($transaction, [
                'transaction_type' => 'umum',
                'transaction_date' => '2026-12-12',
                'description' => 'Coba akun sama',
                'amount' => 1000,
                'debit_account_id' => $transaction->debit_account_id,
                'credit_account_id' => $transaction->debit_account_id,
            ], $s['bendahara']);
            $this->fail('Update dengan akun debit = kredit seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('credit_account_id', $e->errors());
        }

        // Transaksi tidak berubah
        $this->assertEquals($transaction->credit_account_id, $transaction->fresh()->credit_account_id);
    }

    // -----------------------------------------------------------------
    // Post
    // -----------------------------------------------------------------

    public function test_post_creates_balanced_journal_and_locks_transaction(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        $posted = $this->service->post($transaction, $s['bendahara']);

        $this->assertSame(TransactionStatus::Posted, $posted->status);
        $this->assertNotNull($posted->posted_at);
        $this->assertEquals($s['bendahara']->id, $posted->posted_by);

        $entry = $posted->journalEntry;
        $this->assertNotNull($entry);
        $this->assertEquals($posted->transaction_date->format('Y-m-d'), $entry->entry_date->format('Y-m-d'));

        $lines = $entry->lines()->get();
        $this->assertCount(2, $lines);

        $debitLine = $lines->firstWhere('debit', '>', 0);
        $creditLine = $lines->firstWhere('credit', '>', 0);
        $this->assertNotNull($debitLine);
        $this->assertNotNull($creditLine);

        $this->assertEquals($posted->debit_account_id, $debitLine->chart_of_account_id);
        $this->assertEquals($posted->credit_account_id, $creditLine->chart_of_account_id);
        $this->assertSame('150000.00', (string) $debitLine->debit);
        $this->assertSame('150000.00', (string) $creditLine->credit);

        // Keseimbangan double entry
        $this->assertSame(0, bccomp($entry->totalDebit(), $entry->totalCredit(), 2));

        // Audit post berisi nomor bukti dan pelaku
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'post_transaction',
            'subject_type' => 'Transaction',
            'subject_id' => $posted->id,
            'user_id' => $s['bendahara']->id,
        ]);
    }

    public function test_post_twice_rejected_without_duplicate_journal(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        $this->service->post($transaction, $s['bendahara']);

        try {
            $this->service->post($transaction->fresh(), $s['bendahara']);
            $this->fail('Posting kedua seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diposting', $e->getMessage());
            $this->assertStringContainsString($transaction->transaction_number, $e->getMessage());
        }

        // Tidak ada jurnal ganda
        $this->assertSame(1, DB::table('journal_entries')->where('transaction_id', $transaction->id)->count());
        $this->assertSame(2, DB::table('journal_entry_lines')
            ->whereIn('journal_entry_id', DB::table('journal_entries')->where('transaction_id', $transaction->id)->pluck('id'))
            ->count());
    }

    public function test_post_rechecks_amount_and_accounts(): void
    {
        // Nominal nol (bocor lewat edit langsung): posting ditolak
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        $transaction->amount = 0;
        $transaction->save();

        try {
            $this->service->post($transaction->fresh(), $s['bendahara']);
            $this->fail('Posting nominal nol seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('lebih besar dari nol', $e->getMessage());
        }

        // Akun kredit dinonaktifkan setelah draft dibuat
        $transaction->amount = 150000;
        $transaction->save();
        $credit = ChartOfAccount::find($transaction->credit_account_id);
        $credit->is_active = false;
        $credit->save();

        try {
            $this->service->post($transaction->fresh(), $s['bendahara']);
            $this->fail('Posting dengan akun tidak aktif seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak aktif', $e->getMessage());
        }

        // Tidak ada jurnal yang dibuat untuk percobaan gagal
        $this->assertSame(0, DB::table('journal_entries')->where('transaction_id', $transaction->id)->count());
    }

    public function test_post_rejects_same_debit_and_credit_account(): void
    {
        $transaction = $this->createDraft();

        // Bocor lewat edit langsung: akun kredit = akun debit
        $transaction->credit_account_id = $transaction->debit_account_id;
        $transaction->save();

        $s = $this->lastSetup;

        try {
            $this->service->post($transaction->fresh(), $s['bendahara']);
            $this->fail('Posting dengan akun debit = kredit seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak boleh sama', $e->getMessage());
        }
    }

    // -----------------------------------------------------------------
    // Guard posted (model)
    // -----------------------------------------------------------------

    public function test_posted_transaction_cannot_be_updated_or_deleted(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;
        $posted = $this->service->post($transaction, $s['bendahara']);

        // Edit langsung di model ditolak
        $fresh = Transaction::find($posted->id);
        $fresh->description = 'Coba ubah posted';
        try {
            $fresh->save();
            $this->fail('Perubahan posted seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diposting', $e->getMessage());
        }

        // Penghapusan ditolak (model dan service)
        try {
            $fresh->delete();
            $this->fail('Penghapusan posted seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diposting', $e->getMessage());
        }

        try {
            $this->service->delete($fresh, $s['bendahara']);
            $this->fail('Penghapusan posted via service seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diposting', $e->getMessage());
        }

        $this->assertNotNull(Transaction::find($posted->id));

        // Nomor bukti posted tidak pernah berubah
        $this->assertSame($transaction->transaction_number, $fresh->fresh()->transaction_number);
    }

    public function test_posting_transition_cannot_carry_other_field_changes(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        // Percobaan menyelinap mengubah nominal saat transisi posting
        $fresh = Transaction::find($transaction->id);
        $fresh->status = TransactionStatus::Posted;
        $fresh->posted_at = now();
        $fresh->posted_by = $s['bendahara']->id;
        $fresh->amount = 999999;

        try {
            $fresh->save();
            $this->fail('Transisi posting dengan perubahan nominal seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak boleh mengubah data transaksi lain', $e->getMessage());
        }

        // Transaksi tetap draft
        $this->assertSame(TransactionStatus::Draft, $fresh->fresh()->status);
    }

    // -----------------------------------------------------------------
    // Delete draft
    // -----------------------------------------------------------------

    public function test_delete_draft_and_audit(): void
    {
        $transaction = $this->createDraft();
        $s = $this->lastSetup;

        $this->service->delete($transaction, $s['bendahara']);

        $this->assertNull(Transaction::find($transaction->id));

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'delete_transaction',
            'subject_type' => 'Transaction',
            'subject_id' => $transaction->id,
            'user_id' => $s['bendahara']->id,
        ]);
    }
}


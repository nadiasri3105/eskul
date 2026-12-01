<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\AccountingService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 3 Butir 3 (PRD F09, aturan 3.7 nomor 21) — versi service:
 * SPP tunai lewat Input Transaksi dan jurnal otomatis verifikasi
 * transfer.
 *
 * Catatan jujur: concurrency sungguhan (dua proses paralel) tidak
 * bisa diuji di SQLite satu proses. Pertahanan yang diuji di sini
 * adalah urutan lock (lockForUpdate), penolakan sisa <= 0, penolakan
 * form basi, dan unique index payment_id.
 */
class SppCashTransactionTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function service(): PaymentService
    {
        return app(PaymentService::class);
    }

    private function fakeProof(): UploadedFile
    {
        return UploadedFile::fake()->create('bukti.jpg', 200, 'image/jpeg');
    }

    // -----------------------------------------------------------------
    // SPP tunai: happy path
    // -----------------------------------------------------------------

    public function test_spp_cash_creates_verified_payment_and_posted_transaction_with_balanced_journal(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $result = $this->service()->recordSppCashPayment($invoice, $s['bendahara'], 'Bayaran SPP Juli');

        $payment = $result['payment'];
        $transaction = $result['transaction'];

        // Payment tunai terverifikasi, nominal = sisa penuh.
        $this->assertSame('verified', $payment->status);
        $this->assertSame('tunai', $payment->payment_method);
        $this->assertSame('250000.00', (string) $payment->amount);

        // Tagihan lunas.
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('0.00', (string) $invoice->remaining_amount);

        // Transaksi spp_tunai posted, terhubung payment, akun server.
        $this->assertSame('spp_tunai', $transaction->transaction_type);
        $this->assertSame('posted', $transaction->status->value);
        $this->assertSame($payment->id, $transaction->payment_id);
        $this->assertSame('250000.00', (string) $transaction->amount);
        $this->assertSame($s['kas']->id, $transaction->debit_account_id);
        $this->assertSame($s['pendapatanSpp']->id, $transaction->credit_account_id);

        // Jurnal: satu entry, dua baris, seimbang.
        $entry = $transaction->journalEntry()->first();
        $this->assertNotNull($entry);
        $lines = $entry->lines()->get();
        $this->assertCount(2, $lines);

        $debit = $lines->firstWhere('chart_of_account_id', $s['kas']->id);
        $credit = $lines->firstWhere('chart_of_account_id', $s['pendapatanSpp']->id);
        $this->assertNotNull($debit);
        $this->assertNotNull($credit);
        $this->assertSame('250000.00', (string) $debit->debit);
        $this->assertSame('0.00', (string) $debit->credit);
        $this->assertSame('0.00', (string) $credit->debit);
        $this->assertSame('250000.00', (string) $credit->credit);

        $totalDebit = (string) $lines->sum('debit');
        $totalCredit = (string) $lines->sum('credit');
        $this->assertSame(0, bccomp($totalDebit, $totalCredit, 2));
    }

    // -----------------------------------------------------------------
    // Nominal dihitung server: sisa, bukan nominal penuh tagihan
    // -----------------------------------------------------------------

    public function test_amount_is_computed_from_remaining_not_full_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        // Cicilan via transfer (jalur yang sah): 100000 terverifikasi.
        $transfer = $this->service()->submitTransfer($invoice, 100000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($transfer, $s['bendahara']);

        $invoice->refresh();
        $this->assertSame('150000.00', (string) $invoice->remaining_amount);

        // SPP tunai membayar SISA (150000), bukan 250000. Service tidak
        // menerima nominal dari client sama sekali.
        $result = $this->service()->recordSppCashPayment($invoice, $s['bendahara']);

        $this->assertSame('150000.00', (string) $result['payment']->amount);
        $this->assertSame('150000.00', (string) $result['transaction']->amount);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('250000.00', (string) $invoice->paid_amount);
    }

    // -----------------------------------------------------------------
    // Bayar kedua kali / tagihan lunas ditolak
    // -----------------------------------------------------------------

    public function test_second_spp_cash_payment_for_same_invoice_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->service()->recordSppCashPayment($invoice, $s['bendahara']);

        $this->expectException(ValidationException::class);

        $this->service()->recordSppCashPayment($invoice->fresh(), $s['bendahara']);
    }

    public function test_already_paid_invoice_rejects_spp_cash_payment(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        // Lunas lewat transfer penuh.
        $transfer = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($transfer, $s['bendahara']);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);

        $this->expectException(ValidationException::class);

        $this->service()->recordSppCashPayment($invoice, $s['bendahara']);
    }

    // -----------------------------------------------------------------
    // Validasi siswa/kelas yang dikirim harus cocok dengan tagihan
    // -----------------------------------------------------------------

    public function test_invoice_student_mismatch_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        try {
            $this->service()->recordSppCashPayment($invoice, $s['bendahara'], null, $s['otherStudent']->id);
            $this->fail('ValidationException expected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak cocok dengan siswa', implode(' ', $e->errors()['invoice']));
        }

        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
        $this->assertDatabaseMissing('transactions', ['transaction_type' => 'spp_tunai']);
    }

    public function test_invoice_class_mismatch_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        // ID kelas yang tidak ada / tidak sama dengan kelas siswa.
        $wrongClassId = $s['class']->id + 999999;

        $this->expectException(ValidationException::class);

        $this->service()->recordSppCashPayment($invoice, $s['bendahara'], null, $s['student']->id, $wrongClassId);
    }

    // -----------------------------------------------------------------
    // Akun hilang / nonaktif: ditolak, seluruh transaksi rollback
    // -----------------------------------------------------------------

    public function test_missing_income_account_rejects_and_rolls_back_everything(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        ChartOfAccount::where('code', PaymentService::PENDAPATAN_SPP_CODE)->delete();

        try {
            $this->service()->recordSppCashPayment($invoice, $s['bendahara']);
            $this->fail('ValidationException expected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak ditemukan', implode(' ', $e->errors()['account']));
        }

        // Tidak ada payment, tidak ada transaksi, tagihan tetap belum lunas.
        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
        $this->assertDatabaseMissing('transactions', ['transaction_type' => 'spp_tunai']);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_inactive_cash_account_rejects_and_rolls_back_everything(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        ChartOfAccount::where('code', PaymentService::KAS_CODE)->update(['is_active' => false]);

        try {
            $this->service()->recordSppCashPayment($invoice, $s['bendahara']);
            $this->fail('ValidationException expected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak aktif', implode(' ', $e->errors()['account']));
        }

        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
        $this->assertDatabaseMissing('transactions', ['transaction_type' => 'spp_tunai']);
    }

    // -----------------------------------------------------------------
    // Verifikasi transfer: tepat satu transaksi spp_transfer + jurnal
    // -----------------------------------------------------------------

    public function test_verify_transfer_creates_exactly_one_posted_transaction_and_journal(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        // Transfer sebagian (transfer boleh sebagian).
        $payment = $this->service()->submitTransfer($invoice, 100000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($payment, $s['bendahara']);

        // Tepat satu transaksi untuk payment ini, posted, spp_transfer.
        $transactions = \App\Models\Transaction::where('payment_id', $payment->id)->get();
        $this->assertCount(1, $transactions);

        $transaction = $transactions->first();
        $this->assertSame('spp_transfer', $transaction->transaction_type);
        $this->assertSame('posted', $transaction->status->value);
        $this->assertSame('100000.00', (string) $transaction->amount); // nominal payment, bukan sisa
        $this->assertSame($s['bank']->id, $transaction->debit_account_id);
        $this->assertSame($s['pendapatanSpp']->id, $transaction->credit_account_id);

        // Tepat satu jurnal, dua baris, seimbang.
        $entries = \App\Models\JournalEntry::where('transaction_id', $transaction->id)->get();
        $this->assertCount(1, $entries);

        $lines = $entries->first()->lines()->get();
        $this->assertCount(2, $lines);
        $this->assertSame(0, bccomp((string) $lines->sum('debit'), (string) $lines->sum('credit'), 2));

        $debit = $lines->firstWhere('chart_of_account_id', $s['bank']->id);
        $this->assertNotNull($debit);
        $this->assertSame('100000.00', (string) $debit->debit);

        // Tagihan sebagian (partial), bukan lunas.
        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertSame('100000.00', (string) $invoice->paid_amount);
    }

    public function test_second_verification_is_rejected_without_duplicate_journal(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $payment = $this->service()->submitTransfer($invoice, 100000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($payment, $s['bendahara']);

        $this->expectException(ValidationException::class);
        $this->service()->verifyTransfer($payment->fresh(), $s['bendahara']);
    }

    public function test_second_verification_leaves_only_one_transaction_and_journal(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $payment = $this->service()->submitTransfer($invoice, 100000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($payment, $s['bendahara']);

        try {
            $this->service()->verifyTransfer($payment->fresh(), $s['bendahara']);
            $this->fail('ValidationException expected.');
        } catch (ValidationException $e) {
            // ditolak
        }

        $this->assertSame(1, \App\Models\Transaction::where('payment_id', $payment->id)->count());
        $transaction = \App\Models\Transaction::where('payment_id', $payment->id)->first();
        $this->assertSame(1, \App\Models\JournalEntry::where('transaction_id', $transaction->id)->count());
    }

    public function test_inactive_bank_account_blocks_verification_completely(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $payment = $this->service()->submitTransfer($invoice, 100000, $this->fakeProof(), $s['waliUser']);

        ChartOfAccount::where('code', PaymentService::BANK_CODE)->update(['is_active' => false]);

        try {
            $this->service()->verifyTransfer($payment, $s['bendahara']);
            $this->fail('ValidationException expected.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak aktif', implode(' ', $e->errors()['account']));
        }

        // Verifikasi dibatalkan total: payment tetap pending, tagihan
        // tetap belum terbayar, tidak ada transaksi/jurnal.
        $this->assertSame('pending', $payment->fresh()->status);
        $invoice->refresh();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertDatabaseMissing('transactions', ['transaction_type' => 'spp_transfer']);
    }

    // -----------------------------------------------------------------
    // Unique index transactions.payment_id
    // -----------------------------------------------------------------

    public function test_unique_index_exists_on_transactions_payment_id(): void
    {
        $this->setUpSchool();

        $names = collect(Schema::getIndexes('transactions'))->pluck('name');
        $this->assertContains('transactions_payment_id_unique', $names);
    }

    public function test_duplicate_payment_id_transaction_is_rejected_by_database(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $result = $this->service()->recordSppCashPayment($invoice, $s['bendahara']);
        $paymentId = $result['payment']->id;

        // Membuat transaksi lain dengan payment_id yang sama harus gagal
        // (unique index). AccountingService mencoba ulang penomoran
        // beberapa kali lalu berhenti dengan RuntimeException.
        $this->expectException(RuntimeException::class);

        app(AccountingService::class)->create([
            'transaction_type' => 'umum',
            'transaction_date' => now()->toDateString(),
            'description' => 'Duplikat payment_id',
            'amount' => 1000,
            'debit_account_id' => $s['bank']->id,
            'credit_account_id' => $s['pendapatanSpp']->id,
            'payment_id' => $paymentId,
        ], $s['bendahara']);
    }

    // -----------------------------------------------------------------
    // Audit trail
    // -----------------------------------------------------------------

    public function test_spp_cash_payment_is_fully_audit_logged(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $result = $this->service()->recordSppCashPayment($invoice, $s['bendahara']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'record_cash_payment',
            'subject_type' => 'Payment',
            'subject_id' => $result['payment']->id,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'create_transaction',
            'subject_id' => $result['transaction']->id,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'post_transaction',
            'subject_id' => $result['transaction']->id,
        ]);
    }

    public function test_transfer_verification_journal_is_audit_logged(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $payment = $this->service()->submitTransfer($invoice, 100000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($payment, $s['bendahara']);

        $transaction = \App\Models\Transaction::where('payment_id', $payment->id)->first();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'verify_transfer',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'create_transaction',
            'subject_id' => $transaction->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'post_transaction',
            'subject_id' => $transaction->id,
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentVerification;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Kode akun standar untuk jurnal otomatis SPP (Fase 3 Butir 3,
     * PRD F09 + aturan 3.7 nomor 21). Akun diambil server dari
     * chart_of_accounts memakai kode ini; client tidak pernah
     * mengirim akun.
     */
    public const KAS_CODE = '1-1000';

    public const BANK_CODE = '1-1100';

    public const PENDAPATAN_SPP_CODE = '4-4000';


    /**
     * Record a cash payment. The payment is verified immediately and the
     * invoice is recalculated. Uses a transaction + row locking to prevent
     * concurrent overpayment.
     */
    public function recordCashPayment(Invoice $invoice, float $amount, User $bendahara, ?string $notes = null): Payment
    {
        // Guard: periode tertutup (PRD v1.5 F12)
        $today = now()->toDateString();
        if (app(\App\Services\PeriodClosingService::class)->isDateInClosedPeriod($today)) {
            throw new \RuntimeException(
                'Periode '.\App\Models\PeriodClosing::monthFrom($today).' sudah ditutup. Pembayaran SPP tunai tidak dapat dicatat pada periode tertutup.'
            );
        }

        return DB::transaction(function () use ($invoice, $amount, $bendahara, $notes) {
            // Lock the invoice row to serialize concurrent payments.
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

            $this->validatePaymentAmount($invoice, $amount);

            $payment = Payment::create([
                'transaction_number' => $this->generateTransactionNumber(),
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'payment_method' => 'tunai',
                'status' => 'verified',
                'payment_date' => now()->toDateString(),
                'submitted_by' => $bendahara->id,
                'notes' => $notes,
            ]);

            PaymentVerification::create([
                'payment_id' => $payment->id,
                'verified_by' => $bendahara->id,
                'status' => 'verified',
                'verified_at' => now(),
            ]);

            $this->recalculateInvoice($invoice);

            AuditLogger::log(
                'record_cash_payment',
                $payment,
                "Mencatat pembayaran tunai {$payment->transaction_number} sebesar ".number_format($amount, 0, ',', '.')." untuk tagihan {$invoice->invoice_number}.",
                $bendahara,
            );

            return $payment->fresh();
        });
    }

    /**
     * Fase 2b — submit transfer atau QRIS dengan method yang bisa dipilih.
     * Sama seperti submitTransfer tapi menerima method eksplisit.
     */
    public function submitTransferWithMethod(Invoice $invoice, float $amount, $proof, User $wali, string $method, ?string $notes = null): Payment
    {
        $this->ensureWaliOwnsInvoice($wali, $invoice);

        return DB::transaction(function () use ($invoice, $amount, $proof, $wali, $method, $notes) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->isPaid()) {
                throw ValidationException::withMessages([
                    'amount' => 'Tagihan '.$invoice->invoice_number.' sudah lunas.',
                ]);
            }

            $this->validatePaymentAmount($invoice, $amount);

            $path = $proof->store('proofs', 'local');

            $payment = Payment::create([
                'transaction_number' => $this->generateTransactionNumber(),
                'invoice_id'         => $invoice->id,
                'amount'             => $amount,
                'payment_method'     => in_array($method, ['qris', 'transfer']) ? $method : 'transfer',
                'status'             => 'pending',
                'payment_date'       => now()->toDateString(),
                'proof_path'         => $path,
                'submitted_by'       => $wali->id,
                'notes'              => $notes,
            ]);

            AuditLogger::log(
                'submit_transfer',
                $payment,
                "Mengajukan pembayaran {$method} {$payment->transaction_number} sebesar ".number_format($amount, 0, ',', '.')." untuk tagihan {$invoice->invoice_number}.",
                $wali,
            );

            return $payment->fresh();
        });
    }

    /**
     * Submit a transfer payment (by a guardian). Stored as pending; not
     * counted toward paid totals until verified by the bendahara.
     *
     * @throws ValidationException when the wali does not own the invoice's
     *   student, the invoice is already paid, or the amount is invalid.
     */
    public function submitTransfer(Invoice $invoice, float $amount, UploadedFile $proof, User $wali, ?string $notes = null): Payment
    {
        $this->ensureWaliOwnsInvoice($wali, $invoice);

        return DB::transaction(function () use ($invoice, $amount, $proof, $wali, $notes) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->isPaid()) {
                throw ValidationException::withMessages([
                    'amount' => 'Tagihan ini sudah lunas.',
                ]);
            }

            $this->validatePaymentAmount($invoice, $amount);

            $path = $proof->store('proofs', 'local');

            $payment = Payment::create([
                'transaction_number' => $this->generateTransactionNumber(),
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'payment_method' => 'transfer',
                'status' => 'pending',
                'payment_date' => now()->toDateString(),
                'proof_path' => $path,
                'submitted_by' => $wali->id,
                'notes' => $notes,
            ]);

            AuditLogger::log(
                'submit_transfer',
                $payment,
                "Mengajukan pembayaran transfer {$payment->transaction_number} sebesar ".number_format($amount, 0, ',', '.')." untuk tagihan {$invoice->invoice_number}.",
                $wali,
            );

            return $payment->fresh();
        });
    }

    // ---------------------------------------------------------------------
    // SPP tunai via Input Transaksi (Fase 3 Butir 3)
    // ---------------------------------------------------------------------

    /**
     * Catat SPP tunai penuh untuk SATU tagihan lewat Input Transaksi.
     *
     * Nominal TIDAK diterima dari client: sisa tagihan dihitung server
     * di dalam DB::transaction dengan lockForUpdate. Satu tagihan per
     * transaksi; cicilan tunai tidak lewat jalur ini (PRD F09:
     * "pembayaran sebagian tidak berlaku untuk input tunai").
     *
     * Semua dalam satu transaksi database (pemanggilan bersarang
     * memakai savepoint): payment tunai terverifikasi + recalculate
     * + transaksi spp_tunai + posting jurnal, atau tidak sama sekali.
     *
     * @param  int|null  $expectedStudentId  Bila diisi, tagihan harus
     *   milik siswa ini (validasi pilihan siswa di UI).
     * @param  int|null  $expectedClassId  Bila diisi, siswa tagihan
     *   harus berada di kelas ini (validasi filter kelas di UI).
     *
     * @return array{payment: Payment, transaction: Transaction}
     */
    public function recordSppCashPayment(
        Invoice $invoice,
        User $bendahara,
        ?string $notes = null,
        ?int $expectedStudentId = null,
        ?int $expectedClassId = null,
    ): array {
        return DB::transaction(function () use ($invoice, $bendahara, $notes, $expectedStudentId, $expectedClassId) {
            // Kunci tagihan supaya sisa dihitung atomik.
            $locked = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($expectedStudentId !== null && (int) $locked->student_id !== $expectedStudentId) {
                throw ValidationException::withMessages([
                    'invoice' => 'Tagihan yang dipilih tidak cocok dengan siswa yang dipilih.',
                ]);
            }

            if ($expectedClassId !== null && (int) $locked->student->class_id !== $expectedClassId) {
                throw ValidationException::withMessages([
                    'invoice' => 'Tagihan yang dipilih tidak cocok dengan kelas yang dipilih.',
                ]);
            }

            // Nominal = sisa tagihan, dihitung server (bukan dari client).
            $remaining = (string) $locked->remaining_amount;

            if (bccomp($remaining, '0', 2) <= 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'Tagihan '.$locked->invoice_number.' sudah lunas; tidak ada sisa yang perlu dibayar.',
                ]);
            }

            // Akun diambil server; gagal total (rollback) bila tidak ada.
            $kas = $this->requireActiveAccount(self::KAS_CODE, 'Kas');
            $pendapatan = $this->requireActiveAccount(self::PENDAPATAN_SPP_CODE, 'Pendapatan SPP');

            // Payment tunai terverifikasi (lock + validasi + rekalkulasi
            // + audit di dalam method; savepoint bersarang).
            $payment = $this->recordCashPayment($locked, (float) $remaining, $bendahara, $notes);

            // Transaksi spp_tunai langsung dibuat lalu diposting di
            // transaksi database yang sama; jurnal dibuat AccountingService.
            $accounting = app(AccountingService::class);

            $transaction = $accounting->create([
                'transaction_type' => 'spp_tunai',
                'transaction_date' => now()->toDateString(),
                'description' => 'SPP tunai tagihan '.$locked->invoice_number.' — '.($locked->student?->name ?? 'siswa'),
                'amount' => $remaining,
                'debit_account_id' => $kas->id,
                'credit_account_id' => $pendapatan->id,
                'payment_id' => $payment->id,
            ], $bendahara);

            $transaction = $accounting->post($transaction, $bendahara);

            return [
                'payment' => $payment->fresh(),
                'transaction' => $transaction,
            ];
        });
    }

    /**
     * Ambil akun standar berdasarkan kode; wajib ada dan aktif.
     * Melempar ValidationException berbahasa Indonesia bila tidak.
     */
    protected function requireActiveAccount(string $code, string $label): ChartOfAccount
    {
        $account = ChartOfAccount::where('code', $code)->first();

        if ($account === null) {
            throw ValidationException::withMessages([
                'account' => "Akun {$label} ({$code}) tidak ditemukan di daftar akun. Tambahkan akun tersebut terlebih dahulu sebelum mencatat SPP.",
            ]);
        }

        if (! $account->is_active) {
            throw ValidationException::withMessages([
                'account' => "Akun {$label} ({$code}) sedang tidak aktif. Aktifkan akun tersebut terlebih dahulu sebelum mencatat SPP.",
            ]);
        }

        return $account;
    }

    /**
     * Buat transaksi + jurnal terposting untuk sebuah payment (dipakai
     * verifikasi transfer). Akun diambil server. Idempoten ditegakkan
     * lewat cek payment_id + unique index transactions.payment_id.
     */
    protected function createPostedSppTransaction(
        Payment $payment,
        Invoice $invoice,
        User $bendahara,
        string $debitCode,
        string $debitLabel,
        string $description,
    ): Transaction {
        if (Transaction::where('payment_id', $payment->id)->exists()) {
            throw ValidationException::withMessages([
                'payment' => 'Transaksi untuk pembayaran ini sudah ada. Tidak boleh dibuat dua kali.',
            ]);
        }

        $debit = $this->requireActiveAccount($debitCode, $debitLabel);
        $pendapatan = $this->requireActiveAccount(self::PENDAPATAN_SPP_CODE, 'Pendapatan SPP');

        $accounting = app(AccountingService::class);

        // Nominal transaksi = nominal payment itu sendiri (transfer
        // boleh sebagian), bukan sisa tagihan.
        $transaction = $accounting->create([
            'transaction_type' => 'spp_transfer',
            'transaction_date' => now()->toDateString(),
            'description' => $description,
            'amount' => (string) $payment->amount,
            'debit_account_id' => $debit->id,
            'credit_account_id' => $pendapatan->id,
            'payment_id' => $payment->id,
        ], $bendahara);

        return $accounting->post($transaction, $bendahara);
    }

    /**
     * Verify a pending transfer payment. Atomically verifies the payment,
     * recalculates the invoice, and logs the action.
     */
    public function verifyTransfer(Payment $payment, User $bendahara): Payment
    {
        // Guard: periode tertutup (PRD v1.5 F12)
        $today = now()->toDateString();
        if (app(\App\Services\PeriodClosingService::class)->isDateInClosedPeriod($today)) {
            throw new \RuntimeException(
                'Periode '.\App\Models\PeriodClosing::monthFrom($today).' sudah ditutup. Verifikasi transfer tidak dapat dilakukan pada periode tertutup.'
            );
        }

        return DB::transaction(function () use ($payment, $bendahara) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini tidak sedang menunggu verifikasi.',
                ]);
            }

            $invoice = Invoice::lockForUpdate()->findOrFail($payment->invoice_id);

            $amount = (float) $payment->amount;
            $remaining = (float) $invoice->remaining_amount;

            if ($amount > $remaining + 0.0001) {
                throw ValidationException::withMessages([
                    'payment' => 'Nominal transfer melebihi sisa tagihan ('.number_format($remaining, 0, ',', '.').'). Kemungkinan ada pembayaran lain. Tolak pengajuan ini.',
                ]);
            }

            $payment->update(['status' => 'verified']);

            PaymentVerification::create([
                'payment_id' => $payment->id,
                'verified_by' => $bendahara->id,
                'status' => 'verified',
                'verified_at' => now(),
            ]);

            $this->recalculateInvoice($invoice);

            // Fase 3 Butir 3: transaksi + jurnal terposting otomatis
            // di transaksi database yang sama dengan verifikasi.
            // Debit Bank (1-1100), kredit Pendapatan SPP (4-4000);
            // nominal = nominal payment (transfer boleh sebagian).
            $this->createPostedSppTransaction(
                $payment,
                $invoice,
                $bendahara,
                self::BANK_CODE,
                'Bank',
                'SPP transfer terverifikasi '.$payment->transaction_number.' untuk tagihan '.$invoice->invoice_number,
            );

            AuditLogger::log(
                'verify_transfer',
                $payment,
                "Memverifikasi pembayaran transfer {$payment->transaction_number} sebesar ".number_format($amount, 0, ',', '.')." untuk tagihan {$invoice->invoice_number}.",
                $bendahara,
            );

            return $payment->fresh();
        });
    }

    /**
     * Reject a pending transfer payment. A rejection reason is required.
     */
    public function rejectTransfer(Payment $payment, User $bendahara, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $bendahara, $reason) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini tidak sedang menunggu verifikasi.',
                ]);
            }

            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages([
                    'rejection_reason' => 'Alasan penolakan wajib diisi.',
                ]);
            }

            $payment->update(['status' => 'rejected']);

            PaymentVerification::create([
                'payment_id' => $payment->id,
                'verified_by' => $bendahara->id,
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'verified_at' => now(),
            ]);

            // Rejected payments do NOT affect invoice totals.

            AuditLogger::log(
                'reject_transfer',
                $payment,
                "Menolak pembayaran transfer {$payment->transaction_number}. Alasan: {$reason}",
                $bendahara,
            );

            return $payment->fresh();
        });
    }

    /**
     * Recompute an invoice's paid_amount, remaining_amount, and status from
     * its verified payments. Assumes the invoice row is already locked.
     */
    protected function recalculateInvoice(Invoice $invoice): void
    {
        $paid = (float) $invoice->payments()->verified()->sum('amount');
        $total = (float) $invoice->amount;
        $remaining = max(0.0, $total - $paid);

        $invoice->paid_amount = $paid;
        $invoice->remaining_amount = $remaining;
        $invoice->status = $this->computeStatus($paid, $remaining, $invoice);
        $invoice->save();
    }

    protected function computeStatus(float $paid, float $remaining, Invoice $invoice): string
    {
        if ($remaining <= 0.0001) {
            return 'paid';
        }

        $overdue = $invoice->due_date->isPast();

        if ($overdue) {
            return 'overdue';
        }

        return $paid > 0 ? 'partial' : 'unpaid';
    }

    protected function validatePaymentAmount(Invoice $invoice, float $amount): void
    {
        if ($invoice->isPaid()) {
            throw ValidationException::withMessages([
                'amount' => 'Tagihan ini sudah lunas.',
            ]);
        }

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus lebih dari 0.',
            ]);
        }

        $remaining = (float) $invoice->remaining_amount;

        if ($amount > $remaining + 0.0001) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran tidak boleh melebihi sisa tagihan ('.number_format($remaining, 0, ',', '.').').',
            ]);
        }
    }

    /**
     * Ensure the given wali user is linked to the invoice's student.
     * Prevents IDOR: a wali cannot pay for another student's invoice.
     */
    protected function ensureWaliOwnsInvoice(User $wali, Invoice $invoice): void
    {
        $guardian = $wali->guardian;
        if (! $guardian instanceof Guardian) {
            throw ValidationException::withMessages([
                'invoice' => 'Akun Anda tidak terhubung dengan data wali.',
            ]);
        }

        $owns = $invoice->student->guardians()->where('guardians.id', $guardian->id)->exists();
        if (! $owns) {
            abort(403, 'Anda tidak memiliki akses ke tagihan ini.');
        }
    }

    protected function generateTransactionNumber(): string
    {
        $prefix = 'TRX-'.now()->format('Ym').'-';
        $seq = Payment::where('transaction_number', 'like', $prefix.'%')->count() + 1;
        $number = $prefix.str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
        while (Payment::where('transaction_number', $number)->exists()) {
            $seq++;
            $number = $prefix.str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
        }

        return $number;
    }
}

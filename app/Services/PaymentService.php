<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentVerification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * Record a cash payment. The payment is verified immediately and the
     * invoice is recalculated. Uses a transaction + row locking to prevent
     * concurrent overpayment.
     */
    public function recordCashPayment(Invoice $invoice, float $amount, User $bendahara, ?string $notes = null): Payment
    {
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

    /**
     * Verify a pending transfer payment. Atomically verifies the payment,
     * recalculates the invoice, and logs the action.
     */
    public function verifyTransfer(Payment $payment, User $bendahara): Payment
    {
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

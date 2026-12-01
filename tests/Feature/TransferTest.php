<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * PRD KF-TRANSFER — Transfer payment submission, verification, rejection.
 */
class TransferTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    private function service(): PaymentService
    {
        return app(PaymentService::class);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function fakeProof(): UploadedFile
    {
        return UploadedFile::fake()->create('bukti.jpg', 200, 'image/jpeg');
    }

    // -------------------------------------------------------------------------
    // Submission
    // -------------------------------------------------------------------------

    public function test_transfer_submission_creates_pending_payment(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $this->assertSame('pending', $payment->status);
        $this->assertSame('transfer', $payment->payment_method);
        $this->assertNotNull($payment->proof_path);
    }

    public function test_pending_payment_does_not_affect_invoice_totals(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $invoice->refresh();
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertSame('250000.00', (string) $invoice->remaining_amount);
        $this->assertSame('unpaid', $invoice->status);
    }

    public function test_wali_cannot_submit_transfer_for_other_students_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['otherStudent']->id);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
    }

    public function test_transfer_submission_is_audit_logged(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['waliUser']->id,
            'activity' => 'submit_transfer',
            'subject_type' => 'Payment',
            'subject_id' => $payment->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // Verification
    // -------------------------------------------------------------------------

    public function test_bendahara_can_verify_pending_transfer(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $verified = $this->service()->verifyTransfer($payment, $s['bendahara']);

        $this->assertSame('verified', $verified->status);
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('250000.00', (string) $invoice->paid_amount);
        $this->assertSame('0.00', (string) $invoice->remaining_amount);

        // Fase 3 Butir 3: verifikasi otomatis membuat satu transaksi
        // spp_transfer posted dengan jurnal seimbang.
        $this->assertSame(1, \App\Models\Transaction::where('payment_id', $payment->id)->count());
        $transaction = \App\Models\Transaction::where('payment_id', $payment->id)->first();
        $this->assertSame('spp_transfer', $transaction->transaction_type);
        $this->assertSame('posted', $transaction->status->value);
        $this->assertSame('250000.00', (string) $transaction->amount);

        $entry = $transaction->journalEntry()->first();
        $this->assertNotNull($entry);
        $lines = $entry->lines()->get();
        $this->assertCount(2, $lines);
        $this->assertSame(0, bccomp((string) $lines->sum('debit'), (string) $lines->sum('credit'), 2));
    }

    public function test_verification_creates_payment_verification_record(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($payment, $s['bendahara']);

        $this->assertDatabaseHas('payment_verifications', [
            'payment_id' => $payment->id,
            'verified_by' => $s['bendahara']->id,
            'status' => 'verified',
        ]);
    }

    public function test_verification_is_audit_logged(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($payment, $s['bendahara']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'verify_transfer',
        ]);
    }

    public function test_cannot_verify_already_verified_payment(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $this->service()->verifyTransfer($payment, $s['bendahara']);

        $this->expectException(ValidationException::class);
        $this->service()->verifyTransfer($payment->fresh(), $s['bendahara']);
    }

    // -------------------------------------------------------------------------
    // Rejection
    // -------------------------------------------------------------------------

    public function test_bendahara_can_reject_pending_transfer(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $rejected = $this->service()->rejectTransfer($payment, $s['bendahara'], 'Bukti tidak jelas');

        $this->assertSame('rejected', $rejected->status);
    }

    public function test_rejection_without_reason_is_refused(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $this->expectException(ValidationException::class);
        $this->service()->rejectTransfer($payment, $s['bendahara'], '');
    }

    public function test_rejected_payment_does_not_affect_invoice_totals(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $this->service()->rejectTransfer($payment, $s['bendahara'], 'Nominal salah');

        $invoice->refresh();
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertSame('unpaid', $invoice->status);
    }

    public function test_rejection_stores_reason_in_verification_record(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $this->service()->rejectTransfer($payment, $s['bendahara'], 'Bukti buram');

        $this->assertDatabaseHas('payment_verifications', [
            'payment_id' => $payment->id,
            'status' => 'rejected',
            'rejection_reason' => 'Bukti buram',
        ]);
    }

    public function test_rejection_is_audit_logged(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = $this->service()->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $this->service()->rejectTransfer($payment, $s['bendahara'], 'Nominal salah');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'reject_transfer',
        ]);
    }

    // -------------------------------------------------------------------------
    // Kepala cannot verify
    // -------------------------------------------------------------------------

    public function test_kepala_cannot_reach_verifications_route(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('verifications.index'))
            ->assertForbidden();
    }
}

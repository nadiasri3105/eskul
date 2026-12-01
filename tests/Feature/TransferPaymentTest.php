<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * PRD KF-TRANSFER — Transfer payment submission, verification and rejection.
 */
class TransferPaymentTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    private function fakeProof(): UploadedFile
    {
        Storage::fake('local');

        return UploadedFile::fake()->image('bukti.png', 300, 200);
    }

    // -------------------------------------------------------------------------
    // Wali submits transfer — stored as pending
    // -------------------------------------------------------------------------

    public function test_transfer_submission_is_stored_as_pending(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $this->assertSame('pending', $payment->status);
        $this->assertSame('transfer', $payment->payment_method);
        $this->assertNotNull($payment->proof_path);
    }

    // -------------------------------------------------------------------------
    // Pending transfer does NOT update the invoice paid_amount
    // -------------------------------------------------------------------------

    public function test_pending_transfer_is_not_counted_as_payment(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $service->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $invoice->refresh();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
        $this->assertSame('250000.00', (string) $invoice->remaining_amount);
    }

    // -------------------------------------------------------------------------
    // Verification changes status to verified and updates the invoice
    // -------------------------------------------------------------------------

    public function test_verified_transfer_updates_invoice_status(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $service->verifyTransfer($payment, $s['bendahara']);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('250000.00', (string) $invoice->paid_amount);
        $this->assertSame('0.00', (string) $invoice->remaining_amount);

        // Fase 3 Butir 3: satu transaksi spp_transfer posted + jurnal.
        $this->assertSame(1, \App\Models\Transaction::where('payment_id', $payment->id)->count());
        $transaction = \App\Models\Transaction::where('payment_id', $payment->id)->first();
        $this->assertSame('spp_transfer', $transaction->transaction_type);
        $this->assertSame('posted', $transaction->status->value);
        $this->assertNotNull($transaction->journalEntry()->first());
        $this->assertCount(2, $transaction->journalEntry()->first()->lines()->get());
    }

    // -------------------------------------------------------------------------
    // A PaymentVerification record is created on approval
    // -------------------------------------------------------------------------

    public function test_verification_record_is_created_on_approval(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $service->verifyTransfer($payment, $s['bendahara']);

        $this->assertDatabaseHas('payment_verifications', [
            'payment_id' => $payment->id,
            'verified_by' => $s['bendahara']->id,
            'status' => 'verified',
        ]);
    }

    // -------------------------------------------------------------------------
    // Rejection with reason stores rejection record
    // -------------------------------------------------------------------------

    public function test_rejection_stores_reason_and_does_not_change_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $service->rejectTransfer($payment, $s['bendahara'], 'Bukti tidak jelas.');

        $payment->refresh();
        $this->assertSame('rejected', $payment->status);

        $this->assertDatabaseHas('payment_verifications', [
            'payment_id' => $payment->id,
            'status' => 'rejected',
            'rejection_reason' => 'Bukti tidak jelas.',
        ]);

        // Invoice must be unchanged.
        $invoice->refresh();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
    }

    // -------------------------------------------------------------------------
    // Rejection without reason is refused
    // -------------------------------------------------------------------------

    public function test_rejection_without_reason_throws_validation_exception(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $this->expectException(ValidationException::class);

        $service->rejectTransfer($payment, $s['bendahara'], '');
    }

    // -------------------------------------------------------------------------
    // Kepala sekolah cannot verify transfers (server-side route guard)
    // -------------------------------------------------------------------------

    public function test_kepala_cannot_reach_verifications_route(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala'])
            ->get(route('verifications.index'))
            ->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // Wali cannot submit transfer for another wali's student (IDOR)
    // -------------------------------------------------------------------------

    public function test_wali_cannot_submit_transfer_for_other_students_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['otherStudent']->id);

        // The service calls abort(403) for IDOR violations, not ValidationException.
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(PaymentService::class)->submitTransfer(
            $invoice, 250000, $this->fakeProof(), $s['waliUser']
        );
    }

    // -------------------------------------------------------------------------
    // Audit log is created for submission and verification
    // -------------------------------------------------------------------------

    public function test_transfer_submission_creates_audit_log(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = app(PaymentService::class)->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['waliUser']->id,
            'activity' => 'submit_transfer',
            'subject_id' => $payment->id,
        ]);
    }

    public function test_transfer_verification_creates_audit_log(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);
        $payment = $service->submitTransfer($invoice, 250000, $this->fakeProof(), $s['waliUser']);
        $service->verifyTransfer($payment, $s['bendahara']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'verify_transfer',
            'subject_id' => $payment->id,
        ]);
    }
}

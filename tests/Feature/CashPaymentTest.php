<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * PRD KF-CASH — Cash payment recording rules.
 */
class CashPaymentTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // -------------------------------------------------------------------------
    // Happy path
    // -------------------------------------------------------------------------

    public function test_cash_payment_is_recorded_and_invoice_recalculated(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->recordCashPayment($invoice, 250000, $s['bendahara']);

        $this->assertSame('verified', $payment->status);
        $this->assertSame('tunai', $payment->payment_method);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('250000.00', (string) $invoice->paid_amount);
        $this->assertSame('0.00', (string) $invoice->remaining_amount);
    }

    // -------------------------------------------------------------------------
    // Partial payment leaves invoice in "partial" status
    // -------------------------------------------------------------------------

    public function test_partial_cash_payment_sets_invoice_to_partial(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $service->recordCashPayment($invoice, 100000, $s['bendahara']);

        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertSame('100000.00', (string) $invoice->paid_amount);
        $this->assertSame('150000.00', (string) $invoice->remaining_amount);
    }

    // -------------------------------------------------------------------------
    // Amount = 0 is rejected
    // -------------------------------------------------------------------------

    public function test_zero_amount_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->expectException(ValidationException::class);

        app(PaymentService::class)->recordCashPayment($invoice, 0, $s['bendahara']);
    }

    // -------------------------------------------------------------------------
    // Negative amount is rejected
    // -------------------------------------------------------------------------

    public function test_negative_amount_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->expectException(ValidationException::class);

        app(PaymentService::class)->recordCashPayment($invoice, -100, $s['bendahara']);
    }

    // -------------------------------------------------------------------------
    // Amount exceeding remaining is rejected
    // -------------------------------------------------------------------------

    public function test_overpayment_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->expectException(ValidationException::class);

        app(PaymentService::class)->recordCashPayment($invoice, 999999, $s['bendahara']);
    }

    // -------------------------------------------------------------------------
    // Already-paid invoice rejects new cash payment
    // -------------------------------------------------------------------------

    public function test_paid_invoice_rejects_additional_payment(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $service->recordCashPayment($invoice, 250000, $s['bendahara']);
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);

        $this->expectException(ValidationException::class);

        $service->recordCashPayment($invoice, 1, $s['bendahara']);
    }

    // -------------------------------------------------------------------------
    // Audit log is created
    // -------------------------------------------------------------------------

    public function test_cash_payment_creates_audit_log(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $payment = app(PaymentService::class)->recordCashPayment($invoice, 250000, $s['bendahara']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'record_cash_payment',
            'subject_type' => 'Payment',
            'subject_id' => $payment->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // Transaction number is unique
    // -------------------------------------------------------------------------

    public function test_transaction_numbers_are_unique(): void
    {
        $s = $this->setUpSchool();
        $invoice1 = $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');
        $invoice2 = $this->createInvoiceForStudent($s, $s['student']->id, '2026-08');
        $service = app(PaymentService::class);

        $p1 = $service->recordCashPayment($invoice1, 250000, $s['bendahara']);
        $p2 = $service->recordCashPayment($invoice2, 250000, $s['bendahara']);

        $this->assertNotEquals($p1->transaction_number, $p2->transaction_number);
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Invoices\Create;
use App\Models\Invoice;
use App\Models\PaymentRate;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * PRD KF-INVOICE — Billing rules verification.
 */
class InvoiceTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // -------------------------------------------------------------------------
    // Bendahara can create an invoice using the tariff snapshot
    // -------------------------------------------------------------------------

    public function test_bendahara_can_create_invoice_via_livewire(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['bendahara']);

        Livewire::test(Create::class)
            ->set('student_id', $s['student']->id)
            ->set('payment_type_ids', [$s['sppType']->id])
            ->set('academic_year_id', $s['ay']->id)
            ->set('period', '2026-07')
            ->set('due_date', '2026-08-05')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('invoices.index'));

        $this->assertDatabaseHas('invoices', [
            'student_id' => $s['student']->id,
            'payment_type_id' => $s['sppType']->id,
            'period' => '2026-07',
            'amount' => 250000,          // snapshot from rate
            'status' => 'unpaid',
        ]);
    }

    // -------------------------------------------------------------------------
    // Duplicate invoice (same student + type + period) is rejected
    // -------------------------------------------------------------------------

    public function test_duplicate_invoice_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');
    }

    // -------------------------------------------------------------------------
    // Wali cannot create invoices
    // -------------------------------------------------------------------------

    public function test_wali_cannot_create_invoice(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['waliUser'])
            ->get(route('invoices.create'))
            ->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // Changing the tariff of a used rate is rejected; the invoice keeps its snapshot
    // -------------------------------------------------------------------------

    public function test_rate_change_does_not_alter_existing_invoice(): void
    {
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');
        $this->assertSame('250000.00', (string) $invoice->fresh()->amount);

        // Attempt to modify the used rate's amount — must be rejected (PRD F07).
        $this->expectException(\App\Exceptions\RateLockedException::class);
        $s['rate']->update(['amount' => 300000]);
    }

    /**
     * Bidang non-nominal tetap boleh diubah pada tarif yang terpakai.
     */
    public function test_rate_non_amount_fields_still_editable_when_used(): void
    {
        $s = $this->setUpSchool();
        $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');

        $s['rate']->update(['end_date' => '2026-12-31', 'is_active' => false]);

        $this->assertDatabaseHas('payment_rates', [
            'id' => $s['rate']->id,
            'amount' => 250000,
            'is_active' => false,
        ]);
    }

    // -------------------------------------------------------------------------
    // Amount is taken from the rate when not supplied explicitly
    // -------------------------------------------------------------------------

    public function test_invoice_uses_rate_snapshot_when_amount_omitted(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->assertSame('250000.00', (string) $invoice->amount);
    }

    // -------------------------------------------------------------------------
    // Invoice creation is rejected when no rate and no manual amount
    // -------------------------------------------------------------------------

    public function test_invoice_creation_fails_without_rate_and_no_manual_amount(): void
    {
        $s = $this->setUpSchool();

        // Remove the rate entirely so there is nothing to snapshot.
        $s['rate']->delete();

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        app(InvoiceService::class)->create([
            'student_id' => $s['student']->id,
            'payment_type_id' => $s['sppType']->id,
            'academic_year_id' => $s['ay']->id,
            'period' => '2026-08',
            'due_date' => '2026-09-05',
            'amount' => null,
        ], $s['bendahara']);
    }

    // -------------------------------------------------------------------------
    // Audit log is created on invoice creation
    // -------------------------------------------------------------------------

    public function test_invoice_creation_is_audit_logged(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $s['bendahara']->id,
            'activity' => 'create_invoice',
            'subject_type' => 'Invoice',
            'subject_id' => $invoice->id,
        ]);
    }
}

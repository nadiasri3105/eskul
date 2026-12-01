<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * PRD KF-RBAC — Backend role enforcement.
 * Verifies that ALL role restrictions are checked server-side, not just UI-hidden.
 */
class RbacTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // -------------------------------------------------------------------------
    // Wali cannot reach bendahara routes
    // -------------------------------------------------------------------------

    public function test_wali_cannot_access_bendahara_dashboard(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('dashboard.bendahara'))
            ->assertForbidden();
    }

    public function test_wali_cannot_access_students_index(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('students.index'))
            ->assertForbidden();
    }

    public function test_wali_cannot_access_invoices_create(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('invoices.create'))
            ->assertForbidden();
    }

    public function test_wali_cannot_access_verifications(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('verifications.index'))
            ->assertForbidden();
    }

    public function test_wali_cannot_access_payment_rates(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('payment-rates.index'))
            ->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // Kepala cannot reach operational (write) bendahara routes
    // -------------------------------------------------------------------------

    public function test_kepala_cannot_access_invoices_create(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('invoices.create'))
            ->assertForbidden();
    }

    public function test_kepala_cannot_access_verifications(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('verifications.index'))
            ->assertForbidden();
    }

    public function test_kepala_cannot_access_students_index(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('students.index'))
            ->assertForbidden();
    }

    public function test_kepala_cannot_access_wali_dashboard(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('wali.dashboard'))
            ->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // Bendahara can access operational routes
    // -------------------------------------------------------------------------

    public function test_bendahara_can_access_dashboard(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('dashboard.bendahara'))
            ->assertOk();
    }

    public function test_bendahara_can_access_invoices(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('invoices.index'))
            ->assertOk();
    }

    public function test_bendahara_can_access_verifications(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('verifications.index'))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // Kepala can access read-only report routes
    // -------------------------------------------------------------------------

    public function test_kepala_can_access_own_dashboard(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('dashboard.kepala'))
            ->assertOk();
    }

    public function test_kepala_can_access_income_report(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('kepala.reports.income'))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // Wali IDOR: cannot view another wali's invoice via URL manipulation
    // -------------------------------------------------------------------------

    public function test_wali_cannot_view_other_students_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['otherStudent']->id);

        $this->actingAs($s['waliUser'])
            ->get(route('wali.invoices.show', $invoice))
            ->assertForbidden();
    }

    public function test_wali_can_view_own_students_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['waliUser'])
            ->get(route('wali.invoices.show', $invoice))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // Guest is redirected to login for all protected routes
    // -------------------------------------------------------------------------

    public function test_guest_redirected_from_bendahara_dashboard(): void
    {
        $this->get(route('dashboard.bendahara'))->assertRedirect(route('login'));
    }

    public function test_guest_redirected_from_wali_dashboard(): void
    {
        $this->get(route('wali.dashboard'))->assertRedirect(route('login'));
    }
}

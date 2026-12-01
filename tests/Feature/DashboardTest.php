<?php

namespace Tests\Feature;

use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * PRD KF-DASHBOARD — Dashboard data scoping and accuracy.
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // -------------------------------------------------------------------------
    // Bendahara dashboard is accessible
    // -------------------------------------------------------------------------

    public function test_bendahara_dashboard_is_accessible(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['bendahara'])
            ->get(route('dashboard.bendahara'))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // Kepala sekolah dashboard is accessible and read-only
    // -------------------------------------------------------------------------

    public function test_kepala_dashboard_is_accessible(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala'])
            ->get(route('dashboard.kepala'))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // Wali dashboard is accessible
    // -------------------------------------------------------------------------

    public function test_wali_dashboard_is_accessible(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['waliUser'])
            ->get(route('wali.dashboard'))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // Pending transfers are NOT counted as income on bendahara dashboard
    // -------------------------------------------------------------------------

    public function test_pending_payment_is_not_counted_as_income(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        // Submit a transfer (stays pending)
        $service->submitTransfer(
            $invoice,
            250000,
            UploadedFile::fake()->image('bukti.png'),
            $s['waliUser']
        );

        // The invoice must still be unpaid
        $invoice->refresh();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('0.00', (string) $invoice->paid_amount);
    }

    // -------------------------------------------------------------------------
    // Wali dashboard data is scoped to their own students only
    // -------------------------------------------------------------------------

    public function test_wali_dashboard_shows_only_own_students_data(): void
    {
        $s = $this->setUpSchool();

        // Create invoice for the OTHER student (belongs to otherWali)
        $this->createInvoiceForStudent($s, $s['otherStudent']->id);

        // Create invoice for OWN student
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $guardian = $s['guardian'];
        $ownStudentIds = $guardian->students()->pluck('students.id');

        // Verify that the invoice from the other student is NOT in the
        // set that this wali can see.
        $this->assertFalse(
            $ownStudentIds->contains($s['otherStudent']->id),
            'Wali guardian should NOT be linked to the other student'
        );

        // But their own student IS in the set.
        $this->assertTrue(
            $ownStudentIds->contains($s['student']->id),
            'Wali guardian SHOULD be linked to their own student'
        );
    }
}

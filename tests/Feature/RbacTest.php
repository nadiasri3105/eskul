<?php

namespace Tests\Feature;

use App\Livewire\Payments\Index as PaymentsIndex;
use App\Livewire\Students\Index as StudentsIndex;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * PRD KF-RBAC — Backend role enforcement (4 role: Admin, Bendahara,
 * Kepala Sekolah, Orang Tua/Wali). Semua pembatasan dicek di server,
 * bukan hanya disembunyikan di menu.
 */
class RbacTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    /** Rute data induk yang kini milik Admin. */
    protected array $masterDataRoutes = [
        'students.index', 'students.promotion', 'classes.index', 'guardians.index',
        'academic-years.index', 'payment-types.index', 'payment-rates.index',
    ];

    // -------------------------------------------------------------------------
    // Admin mengelola data induk
    // -------------------------------------------------------------------------

    public function test_admin_can_access_master_data_routes(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['admin'])
            ->get(route('dashboard.admin'))
            ->assertOk();

        foreach ($this->masterDataRoutes as $routeName) {
            $this->actingAs($s['admin'])
                ->get(route($routeName))
                ->assertOk();
        }
    }

    // -------------------------------------------------------------------------
    // Bendahara tidak lagi bisa membuka data induk (403)
    // -------------------------------------------------------------------------

    public function test_bendahara_cannot_access_master_data_routes(): void
    {
        $s = $this->setUpSchool();

        foreach ($this->masterDataRoutes as $routeName) {
            $this->actingAs($s['bendahara'])
                ->get(route($routeName))
                ->assertForbidden();
        }
    }

    public function test_bendahara_cannot_mount_master_data_component(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        // abort(403) di hook trait boot dikembalikan Livewire::test()
        // sebagai respons 403 (HttpException tetap ditangani kernel),
        // bukan sebagai exception.
        Livewire::test(StudentsIndex::class)->assertStatus(403);
    }

    /**
     * Aksi data induk yang dipanggil langsung ditolak:
     * komponen dimuat sebagai Admin, sesi berganti ke Bendahara,
     * lalu save() dipanggil — 403 dan tidak ada data baru.
     */
    public function test_bendahara_cannot_run_master_data_save_action(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $component = Livewire::test(StudentsIndex::class)
            ->set('nis', '20260999')
            ->set('name', 'Siswa Terlarang')
            ->set('gender', 'L')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->set('status', 'aktif');

        $countBefore = Student::count();

        $this->actingAs($s['bendahara']);

        $component->call('save')->assertStatus(403);

        $this->assertSame($countBefore, Student::count());
        $this->assertDatabaseMissing('students', ['nis' => '20260999']);
    }

    // -------------------------------------------------------------------------
    // Admin tidak bisa mencatat transaksi / pembayaran
    // -------------------------------------------------------------------------

    public function test_admin_cannot_access_operational_routes(): void
    {
        $s = $this->setUpSchool();

        foreach (['dashboard.bendahara', 'invoices.index', 'invoices.create', 'payments.index', 'verifications.index', 'transactions.index', 'activity-logs.index'] as $routeName) {
            $this->actingAs($s['admin'])
                ->get(route($routeName))
                ->assertForbidden();
        }
    }

    public function test_admin_cannot_mount_payment_component(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(PaymentsIndex::class)->assertStatus(403);
    }

    /**
     * Aksi pembayaran tunai SPP yang dipanggil langsung ditolak:
     * komponen dimuat sebagai Bendahara dengan tagihan terpilih,
     * sesi berganti ke Admin, lalu paySppCash() dipanggil —
     * 403 dan pembayaran tidak tercatat. Nominal dihitung server,
     * jadi tidak ada input nominal yang perlu diatur.
     */
    public function test_admin_cannot_run_payment_save_action(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['bendahara']);

        $component = Livewire::test(PaymentsIndex::class)
            ->set('selectedInvoiceId', $invoice->id);

        $this->actingAs($s['admin']);

        $component->call('paySppCash')->assertStatus(403);

        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
        $this->assertDatabaseMissing('transactions', ['transaction_type' => 'spp_tunai']);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    /**
     * Kepala Sekolah dan Orang Tua/Wali ditolak di rute pembayaran dan
     * input transaksi (403) — halaman keuangan operasional milik
     * bendahara saja.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('nonBendaharaRolesProvider')]
    public function test_non_bendahara_cannot_access_payment_and_transaction_routes(string $roleKey): void
    {
        $s = $this->setUpSchool();

        foreach (['payments.index', 'transactions.index'] as $routeName) {
            $this->actingAs($s[$roleKey])
                ->get(route($routeName))
                ->assertForbidden();
        }
    }

    /**
     * Aksi pembayaran tunai SPP langsung juga ditolak untuk Kepala
     * Sekolah dan Orang Tua/Wali (pola: mount sah sebagai bendahara,
     * ganti actingAs, panggil aksi).
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('nonBendaharaRolesProvider')]
    public function test_non_bendahara_cannot_run_payment_action(string $roleKey): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['bendahara']);

        $component = Livewire::test(PaymentsIndex::class)
            ->set('selectedInvoiceId', $invoice->id);

        $this->actingAs($s[$roleKey]);

        $component->call('paySppCash')->assertStatus(403);

        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
        $this->assertDatabaseMissing('transactions', ['transaction_type' => 'spp_tunai']);
    }

    public static function nonBendaharaRolesProvider(): array
    {
        return [
            'admin' => ['admin'],
            'kepala_sekolah' => ['kepala'],
            'orang_tua_wali' => ['waliUser'],
        ];
    }

    // -------------------------------------------------------------------------
    // Wali dan Kepala Sekolah tidak bisa membuka halaman admin
    // -------------------------------------------------------------------------

    public function test_wali_cannot_access_admin_pages(): void
    {
        $s = $this->setUpSchool();

        foreach ($this->masterDataRoutes as $routeName) {
            $this->actingAs($s['waliUser'])
                ->get(route($routeName))
                ->assertForbidden();
        }
        $this->actingAs($s['waliUser'])
            ->get(route('dashboard.admin'))
            ->assertForbidden();
    }

    public function test_kepala_cannot_access_admin_pages(): void
    {
        $s = $this->setUpSchool();

        foreach ($this->masterDataRoutes as $routeName) {
            $this->actingAs($s['kepala'])
                ->get(route($routeName))
                ->assertForbidden();
        }
        $this->actingAs($s['kepala'])
            ->get(route('dashboard.admin'))
            ->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // Perilaku role lama di luar data induk tidak berubah
    // -------------------------------------------------------------------------

    public function test_bendahara_still_accesses_operational_routes(): void
    {
        $s = $this->setUpSchool();

        foreach (['dashboard.bendahara', 'invoices.index', 'invoices.create', 'transactions.index', 'verifications.index', 'reports.index', 'activity-logs.index'] as $routeName) {
            $this->actingAs($s['bendahara'])
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_bendahara_still_sees_students_list_when_creating_invoice(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['bendahara'])
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('Andi Saputra');
    }

    public function test_wali_cannot_access_bendahara_dashboard(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('dashboard.bendahara'))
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

    public function test_kepala_cannot_access_wali_dashboard(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('wali.dashboard'))
            ->assertForbidden();
    }

    public function test_kepala_can_access_own_dashboard(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('dashboard.kepala'))
            ->assertOk();
    }

    public function test_kepala_can_access_reports_index(): void
    {
        $s = $this->setUpSchool();
        // PRD v1.5 F17: Kepala hanya punya menu Laporan (index), bukan income/arrears/statistics.
        $this->actingAs($s['kepala'])
            ->get(route('kepala.reports.index'))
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

    public function test_guest_redirected_from_admin_dashboard(): void
    {
        $this->get(route('dashboard.admin'))->assertRedirect(route('login'));
    }
}

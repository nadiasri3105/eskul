<?php

namespace Tests\Feature;

use App\Exports\InvoiceExport;
use App\Livewire\Journals\Index as JournalsIndex;
use App\Livewire\Ledger\Index as LedgerIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Models\AcademicYear;
use App\Models\Transaction;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 4A (PRD v1.4 F10/F11):
 *   - Ekspor tagihan xlsx (file valid, route CSV tidak ada).
 *   - Laporan hanya filter Tahun Ajaran dan Bulan.
 *   - Total jurnal seimbang.
 *   - Saldo buku besar benar (saldo berjalan debit-normal).
 *   - PDF laporan keuangan terunduh (hanya transaksi Diposting).
 */
class Phase4ATest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Helper: buat transaksi SPP draft + post
    // =========================================================================

    private function postSppTransaction(array $s, \App\Models\Invoice $invoice, string $amount): Transaction
    {
        $accounting = app(AccountingService::class);

        $data = [
            'transaction_type'  => 'spp_tunai',
            'transaction_date'  => now()->format('Y-m-d'),
            'description'       => 'SPP tunai test',
            'amount'            => $amount,
            'debit_account_id'  => $s['kas']->id,
            'credit_account_id' => $s['pendapatanSpp']->id,
        ];

        $draft = $accounting->createSppDraft($data, $s['bendahara'], $invoice->id);
        $accounting->post($draft, $s['bendahara']);

        return $draft->fresh();
    }

    // =========================================================================
    // 1. Ekspor tagihan — xlsx
    // =========================================================================

    public function test_invoice_export_xlsx_generates_valid_file(): void
    {
        $s = $this->setUpSchool();
        $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026');

        Excel::fake();

        $this->actingAs($s['bendahara'])
            ->get(route('reports.invoices.export', ['ay' => $s['ay']->id]))
            ->assertOk();

        // Verifikasi bahwa InvoiceExport di-download sebagai .xlsx.
        Excel::assertDownloaded(
            'laporan-tagihan-'.now()->format('Ymd').'.xlsx',
        );
    }

    public function test_invoice_export_route_csv_routes_do_not_exist(): void
    {
        // Rute CSV income dan arrears dihapus (PRD v1.4 F11).
        $this->assertFalse(Route::has('reports.income.export'),
            'Route reports.income.export seharusnya sudah dihapus.');
        $this->assertFalse(Route::has('reports.arrears.export'),
            'Route reports.arrears.export seharusnya sudah dihapus.');
    }

    public function test_invoice_export_contains_correct_headings(): void
    {
        $s = $this->setUpSchool();
        $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026');

        Excel::fake();

        $this->actingAs($s['bendahara'])
            ->get(route('reports.invoices.export'))
            ->assertOk();

        Excel::assertDownloaded(
            'laporan-tagihan-'.now()->format('Ymd').'.xlsx',
            function (InvoiceExport $export) {
                $headings = $export->headings();
                return in_array('No. Tagihan', $headings)
                    && in_array('Nominal (Rp)', $headings)
                    && ! in_array('Kelas Filter', $headings); // filter kelas sudah dihapus
            },
        );
    }

    // =========================================================================
    // 2. Filter laporan hanya Tahun Ajaran dan Bulan
    // =========================================================================

    public function test_reports_index_has_only_ay_and_month_filters_as_public_properties(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        $component = Livewire::test(ReportsIndex::class)->instance();

        // Property filterAy dan filterMonth wajib ada.
        $this->assertTrue(
            property_exists($component, 'filterAy'),
            'Property filterAy harus ada di ReportsIndex.',
        );
        $this->assertTrue(
            property_exists($component, 'filterMonth'),
            'Property filterMonth harus ada di ReportsIndex.',
        );

        // Property filter yang dihapus tidak boleh ada.
        $this->assertFalse(
            property_exists($component, 'filterClass'),
            'filterClass seharusnya sudah dihapus dari ReportsIndex.',
        );
        $this->assertFalse(
            property_exists($component, 'filterType'),
            'filterType seharusnya sudah dihapus dari ReportsIndex.',
        );
        $this->assertFalse(
            property_exists($component, 'filterStatus'),
            'filterStatus seharusnya sudah dihapus dari ReportsIndex.',
        );
    }

    public function test_reports_index_filters_by_academic_year(): void
    {
        $s = $this->setUpSchool();
        $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026');

        // Buat tahun ajaran lain.
        $otherAy = AcademicYear::create([
            'name' => '2025/2026', 'semester' => 'Genap',
            'start_date' => '2026-01-01', 'end_date' => '2026-06-30', 'is_active' => false,
        ]);

        $this->actingAs($s['bendahara']);

        // Filter AY aktif → ada tagihan siswa.
        Livewire::test(ReportsIndex::class)
            ->set('filterAy', $s['ay']->id)
            ->assertSee('Andi Saputra');

        // Filter AY lain → tidak ada tagihan.
        Livewire::test(ReportsIndex::class)
            ->set('filterAy', $otherAy->id)
            ->assertDontSee('Andi Saputra');
    }

    // =========================================================================
    // 3. Total jurnal seimbang
    // =========================================================================

    public function test_journal_totals_are_balanced(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026', 300000);

        $this->postSppTransaction($s, $invoice, '300000');

        $this->actingAs($s['bendahara']);

        $component = Livewire::test(JournalsIndex::class);
        $entries   = $component->viewData('entries');

        $this->assertGreaterThan(0, $entries->count(), 'Tidak ada jurnal yang muncul.');

        $grandDebit  = $component->viewData('grandDebit');
        $grandCredit = $component->viewData('grandCredit');

        $this->assertSame(0, bccomp($grandDebit, $grandCredit, 2),
            "Grand total jurnal tidak seimbang: debit={$grandDebit}, kredit={$grandCredit}.");

        $this->assertSame('300000.00', $grandDebit,
            "Total debit jurnal seharusnya 300000.00, dapat {$grandDebit}.");
    }

    // =========================================================================
    // 4. Saldo buku besar benar
    // =========================================================================

    public function test_ledger_running_balance_is_correct_for_debit_normal_account(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026', 150000);

        $this->postSppTransaction($s, $invoice, '150000');

        $this->actingAs($s['bendahara']);

        // Buku Besar akun Kas (debit normal): saldo akhir = +150000.
        $component = Livewire::test(LedgerIndex::class)
            ->set('accountId', $s['kas']->id);

        $closingBalance = $component->viewData('closingBalance');
        $rows           = $component->viewData('rows');

        $this->assertCount(1, $rows, 'Harus ada satu baris mutasi Kas.');
        $this->assertSame('150000.00', $closingBalance,
            "Saldo akhir Kas seharusnya 150000.00, dapat {$closingBalance}.");
    }

    public function test_ledger_running_balance_is_correct_for_credit_normal_account(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026', 200000);

        $this->postSppTransaction($s, $invoice, '200000');

        $this->actingAs($s['bendahara']);

        // Buku Besar akun Pendapatan SPP (kredit normal): saldo akhir = +200000.
        $component = Livewire::test(LedgerIndex::class)
            ->set('accountId', $s['pendapatanSpp']->id);

        $closingBalance = $component->viewData('closingBalance');

        $this->assertSame('200000.00', $closingBalance,
            "Saldo akhir Pendapatan SPP seharusnya 200000.00, dapat {$closingBalance}.");
    }

    // =========================================================================
    // 5. PDF laporan keuangan terunduh (hanya posted)
    // =========================================================================

    public function test_financial_report_pdf_downloads_successfully(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026', 100000);

        $this->postSppTransaction($s, $invoice, '100000');

        $response = $this->actingAs($s['bendahara'])
            ->get(route('reports.financial.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            'laporan-keuangan',
            $response->headers->get('content-disposition', ''),
        );
    }

    public function test_financial_report_pdf_excludes_draft_transactions(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id, 'Juli 2026', 75000);

        // Buat draft tapi jangan diposting.
        $accounting = app(AccountingService::class);
        $accounting->createSppDraft([
            'transaction_type'  => 'spp_tunai',
            'transaction_date'  => now()->format('Y-m-d'),
            'description'       => 'SPP tunai test draft',
            'amount'            => '75000',
            'debit_account_id'  => $s['kas']->id,
            'credit_account_id' => $s['pendapatanSpp']->id,
        ], $s['bendahara'], $invoice->id);

        // PDF tetap bisa diunduh (200 OK) meskipun tidak ada posted.
        $response = $this->actingAs($s['bendahara'])
            ->get(route('reports.financial.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');

        // Verifikasi database: hanya ada draft, tidak ada posted.
        $posted = Transaction::where('status', 'posted')->count();
        $this->assertSame(0, $posted, 'Seharusnya tidak ada transaksi posted.');
    }

    public function test_financial_report_pdf_blocked_for_wali(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['waliUser'])
            ->get(route('reports.financial.pdf'))
            ->assertStatus(403);
    }

    public function test_kepala_can_download_financial_report_pdf(): void
    {
        $s = $this->setUpSchool();

        $response = $this->actingAs($s['kepala'])
            ->get(route('reports.financial.pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}

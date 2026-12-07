<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\BendaharaDashboard;
use App\Livewire\Invoices\Create as InvoicesCreate;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase R2b — Generate terpisah, ekspor Jurnal Umum, Riwayat Aktivitas keuangan.
 */
class PhaseR2bTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // 1. Buat Tagihan — tampilan dua kategori terpisah + ringkasan jumlah siswa
    // =========================================================================

    public function test_create_view_shows_reguler_and_beasiswa_counts_in_bulk_mode(): void
    {
        $s = $this->setUpSchool();

        // Tambah siswa beasiswa
        Student::create([
            'nis' => '20260099', 'name' => 'Siswa Beasiswa', 'gender' => 'P',
            'class_id' => $s['class']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2026, 'status' => 'aktif', 'category' => 'beasiswa',
        ]);

        $this->actingAs($s['bendahara']);
        $html = Livewire::test(InvoicesCreate::class)
            ->set('bulk', true)
            ->html();

        // Harus tampil label kategori
        $this->assertStringContainsString('Reguler', $html);
        $this->assertStringContainsString('Beasiswa', $html);
        // Harus ada angka jumlah siswa (setidaknya "1 siswa")
        $this->assertStringContainsString('siswa', $html);
        // Tidak boleh ada checkbox "Generate untuk semua siswa aktif" lama
        $this->assertStringNotContainsString('Generate untuk semua siswa aktif', $html);
    }

    public function test_create_bulk_mode_shows_correct_reguler_count(): void
    {
        $s = $this->setUpSchool();

        // Setup: 1 reguler (dari setUpSchool) + 2 reguler tambahan + 1 beasiswa
        Student::create([
            'nis' => '20260010', 'name' => 'Reguler 2', 'gender' => 'L',
            'class_id' => $s['class']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2026, 'status' => 'aktif', 'category' => 'reguler',
        ]);
        Student::create([
            'nis' => '20260099', 'name' => 'Siswa Beasiswa', 'gender' => 'P',
            'class_id' => $s['class']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2026, 'status' => 'aktif', 'category' => 'beasiswa',
        ]);

        $this->actingAs($s['bendahara']);
        $component = Livewire::test(InvoicesCreate::class)->set('bulk', true);

        // countReguler = 3 (student + otherStudent dari setUpSchool + reguler 2 tambahan)
        // countBeasiswa = 1
        $component->assertViewHas('countReguler', 3);
        $component->assertViewHas('countBeasiswa', 1);
    }

    public function test_generate_reguler_only_does_not_create_for_beasiswa(): void
    {
        $s = $this->setUpSchool();

        $beasiswaStudent = Student::create([
            'nis' => '20260099', 'name' => 'Siswa Beasiswa', 'gender' => 'P',
            'class_id' => $s['class']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2026, 'status' => 'aktif', 'category' => 'beasiswa',
        ]);

        $this->actingAs($s['bendahara']);
        Livewire::test(InvoicesCreate::class)
            ->set('bulk', true)
            ->set('payment_type_ids', [$s['sppType']->id])
            ->set('academic_year_id', $s['ay']->id)
            ->set('period', 'September 2026')
            ->set('due_date', now()->addMonth()->format('Y-m-d'))
            ->set('targetReguler', true)
            ->set('targetBeasiswa', false)
            ->call('save');

        $this->assertDatabaseHas('invoices', ['student_id' => $s['student']->id, 'period' => 'September 2026']);
        $this->assertDatabaseMissing('invoices', ['student_id' => $beasiswaStudent->id, 'period' => 'September 2026']);
    }

    public function test_generate_beasiswa_only_does_not_create_for_reguler(): void
    {
        $s = $this->setUpSchool();

        $beasiswaStudent = Student::create([
            'nis' => '20260099', 'name' => 'Siswa Beasiswa', 'gender' => 'P',
            'class_id' => $s['class']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2026, 'status' => 'aktif', 'category' => 'beasiswa',
        ]);

        $this->actingAs($s['bendahara']);
        Livewire::test(InvoicesCreate::class)
            ->set('bulk', true)
            ->set('payment_type_ids', [$s['sppType']->id])
            ->set('academic_year_id', $s['ay']->id)
            ->set('period', 'September 2026')
            ->set('due_date', now()->addMonth()->format('Y-m-d'))
            ->set('targetReguler', false)
            ->set('targetBeasiswa', true)
            ->call('save');

        $this->assertDatabaseMissing('invoices', ['student_id' => $s['student']->id, 'period' => 'September 2026']);
        $this->assertDatabaseHas('invoices', ['student_id' => $beasiswaStudent->id, 'period' => 'September 2026']);
    }

    // =========================================================================
    // 2. Ekspor Jurnal Umum — PDF dan Excel berhasil dan tercatat di audit trail
    // =========================================================================

    public function test_journal_pdf_export_returns_ok_and_is_logged(): void
    {
        $s = $this->setUpSchool();

        // Buat transaksi yang sudah diposting
        $acct  = app(AccountingService::class);
        $draft = $acct->create([
            'transaction_type'  => 'umum',
            'transaction_date'  => now()->format('Y-m-d'),
            'description'       => 'Test jurnal PDF',
            'amount'            => 150000,
            'debit_account_id'  => $s['kas']->id,
            'credit_account_id' => $s['pendapatanSpp']->id,
        ], $s['bendahara']);
        $acct->post($draft, $s['bendahara']);

        $logsBefore = ActivityLog::count();

        $this->actingAs($s['bendahara'])
            ->get(route('journals.export.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertGreaterThan($logsBefore, ActivityLog::count(), 'Ekspor PDF jurnal harus dicatat di audit trail');
        $this->assertDatabaseHas('activity_logs', ['activity' => 'export_journal']);
    }

    public function test_journal_excel_export_returns_ok_and_is_logged(): void
    {
        $s = $this->setUpSchool();

        $acct  = app(AccountingService::class);
        $draft = $acct->create([
            'transaction_type'  => 'umum',
            'transaction_date'  => now()->format('Y-m-d'),
            'description'       => 'Test jurnal Excel',
            'amount'            => 150000,
            'debit_account_id'  => $s['kas']->id,
            'credit_account_id' => $s['pendapatanSpp']->id,
        ], $s['bendahara']);
        $acct->post($draft, $s['bendahara']);

        $logsBefore = ActivityLog::count();

        $this->actingAs($s['bendahara'])
            ->get(route('journals.export.excel'))
            ->assertOk();

        $this->assertGreaterThan($logsBefore, ActivityLog::count(), 'Ekspor Excel jurnal harus dicatat di audit trail');
        $this->assertDatabaseHas('activity_logs', ['activity' => 'export_journal']);
    }

    public function test_journal_export_blocked_for_non_bendahara(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['waliUser'])
            ->get(route('journals.export.pdf'))
            ->assertForbidden();

        $this->actingAs($s['waliUser'])
            ->get(route('journals.export.excel'))
            ->assertForbidden();
    }

    // =========================================================================
    // 3. Riwayat Aktivitas — mengecualikan log non-keuangan
    // =========================================================================

    public function test_dashboard_activity_log_excludes_login_events(): void
    {
        $s = $this->setUpSchool();

        // Catat log non-keuangan
        AuditLogger::log('login', null, 'Login berhasil', $s['bendahara']);
        AuditLogger::log('register', null, 'Registrasi', $s['waliUser']);
        AuditLogger::log('create_student', null, 'Menambah siswa', $s['admin']);

        // Catat log keuangan
        AuditLogger::log('export_report', null, 'Ekspor laporan', $s['bendahara']);
        AuditLogger::log('post_transaction', null, 'Posting transaksi', $s['bendahara']);

        $this->actingAs($s['bendahara']);
        $html = Livewire::test(BendaharaDashboard::class)->html();

        // Log keuangan harus tampil
        $this->assertStringContainsString('export_report', $html);
        $this->assertStringContainsString('post_transaction', $html);
        // Log non-keuangan tidak boleh tampil
        $this->assertStringNotContainsString('Login berhasil', $html);
        $this->assertStringNotContainsString('Registrasi', $html);
    }

    public function test_dashboard_activity_log_shows_financial_events_only(): void
    {
        $s = $this->setUpSchool();

        // Hanya non-keuangan
        AuditLogger::log('login', null, 'Login event', $s['bendahara']);
        AuditLogger::log('update_student', null, 'Update siswa', $s['admin']);

        $this->actingAs($s['bendahara']);
        $html = Livewire::test(BendaharaDashboard::class)->html();

        // Dashboard harus tetap render tanpa error, tapi tidak menampilkan log non-keuangan
        $this->assertStringNotContainsString('Login event', $html);
        $this->assertStringNotContainsString('Update siswa', $html);
        $this->assertStringContainsString('Riwayat Aktivitas', $html);
    }
}

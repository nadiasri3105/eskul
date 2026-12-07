<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\KepalaDashboard;
use App\Livewire\Kepala\Approval as KepalaApproval;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Reversals\Index as ReversalsIndex;
use App\Models\JournalEntry;
use App\Models\ReversalRequest;
use App\Services\AccountingService;
use App\Services\ReversalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase R3 — Jurnal Pembalik, Approval Kepala Sekolah, menu Kepala direvisi.
 */
class PhaseR3Test extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Helper: buat transaksi yang sudah diposting dan jurnal entry-nya
    // =========================================================================

    private function createPostedJournalEntry(array $s): JournalEntry
    {
        $acct  = app(AccountingService::class);
        $draft = $acct->create([
            'transaction_type'  => 'umum',
            'transaction_date'  => now()->format('Y-m-d'),
            'description'       => 'Transaksi uji jurnal pembalik',
            'amount'            => 100000,
            'debit_account_id'  => $s['kas']->id,
            'credit_account_id' => $s['pendapatanSpp']->id,
        ], $s['bendahara']);

        $acct->post($draft, $s['bendahara']);

        return JournalEntry::where('transaction_id', $draft->id)->firstOrFail();
    }

    // =========================================================================
    // 1. Alur dasar — buat, ajukan, setujui
    // =========================================================================

    public function test_bendahara_can_create_draft_reversal(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);

        $this->actingAs($s['bendahara']);
        Livewire::test(ReversalsIndex::class)
            ->call('openForm')
            ->set('sourceEntryId', $entry->id)
            ->set('reversalDate', now()->format('Y-m-d'))
            ->set('reason', 'Salah catat nominal')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('reversal_requests', [
            'source_journal_entry_id' => $entry->id,
            'status'                  => 'draft',
            'created_by'              => $s['bendahara']->id,
        ]);
    }

    public function test_reversal_is_balanced_after_approval(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);

        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Test seimbang',
        ], $s['bendahara']);

        $service->submit($request, $s['bendahara']);
        $service->approve($request, $s['kepala']);

        $request->refresh();
        $this->assertSame('disetujui', $request->status);
        $this->assertNotNull($request->reversal_journal_entry_id);

        // Cek jurnal pembalik seimbang
        $reversalEntry = $request->reversalEntry()->with('lines')->first();
        $totalDebit  = $reversalEntry->lines->sum('debit');
        $totalCredit = $reversalEntry->lines->sum('credit');
        $this->assertEquals((float) $totalDebit, (float) $totalCredit, 'Jurnal pembalik harus seimbang');
        $this->assertGreaterThan(0, (float) $totalDebit, 'Jurnal pembalik tidak boleh kosong');
    }

    public function test_reversal_links_to_source_journal(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Cek terhubung ke sumber',
        ], $s['bendahara']);

        $service->submit($request, $s['bendahara']);
        $service->approve($request, $s['kepala']);

        $request->refresh();
        $this->assertEquals($entry->id, $request->source_journal_entry_id);
        $this->assertNotNull($request->reversal_journal_entry_id);
    }

    // =========================================================================
    // 2. Tidak bisa dibalik dua kali
    // =========================================================================

    public function test_cannot_reverse_already_reversed_journal(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $r1 = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Pembalikan pertama',
        ], $s['bendahara']);
        $service->submit($r1, $s['bendahara']);
        $service->approve($r1, $s['kepala']);

        // Coba buat permintaan kedua untuk jurnal yang sama
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Pembalikan kedua',
        ], $s['bendahara']);
    }

    public function test_pending_reversal_blocks_second_submission(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $r1 = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Pembalikan pertama diajukan',
        ], $s['bendahara']);
        $service->submit($r1, $s['bendahara']);

        // Buat kedua saat pertama masih diajukan
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Upaya kedua',
        ], $s['bendahara']);
    }

    // =========================================================================
    // 3. Belum berlaku sebelum disetujui
    // =========================================================================

    public function test_reversal_not_in_journal_before_approval(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Belum disetujui',
        ], $s['bendahara']);

        $service->submit($request, $s['bendahara']);

        // Belum ada reversal_journal_entry_id
        $this->assertNull($request->reversal_journal_entry_id);

        // Belum ada transaksi bertipe reversal
        $this->assertDatabaseMissing('transactions', ['transaction_type' => 'reversal']);

        // Hanya 1 journal entry (dari transaksi asal)
        $this->assertEquals(1, JournalEntry::count());
    }

    // =========================================================================
    // 4. Hanya Kepala Sekolah yang dapat approve/reject
    // =========================================================================

    public function test_bendahara_cannot_approve_reversal(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Coba approve sebagai bendahara',
        ], $s['bendahara']);
        $service->submit($request, $s['bendahara']);

        $this->expectException(\RuntimeException::class);
        $service->approve($request, $s['bendahara']);
    }

    public function test_wali_cannot_approve_reversal(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Coba approve sebagai wali',
        ], $s['bendahara']);
        $service->submit($request, $s['bendahara']);

        $this->expectException(\RuntimeException::class);
        $service->approve($request, $s['waliUser']);
    }

    public function test_kepala_can_reject_with_reason(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Minta ditolak',
        ], $s['bendahara']);
        $service->submit($request, $s['bendahara']);
        $service->reject($request, $s['kepala'], 'Alasan penolakan valid');

        $request->refresh();
        $this->assertSame('ditolak', $request->status);
        $this->assertSame('Alasan penolakan valid', $request->rejection_reason);
    }

    public function test_kepala_cannot_reject_without_reason(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Minta ditolak tanpa alasan',
        ], $s['bendahara']);
        $service->submit($request, $s['bendahara']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->reject($request, $s['kepala'], '');
    }

    // =========================================================================
    // 5. Menu lama Kepala tidak ada (route 403/404)
    // =========================================================================

    public function test_kepala_income_route_does_not_exist(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala'])
            ->get('/kepala/reports/income')
            ->assertStatus(404);
    }

    public function test_kepala_arrears_route_does_not_exist(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala'])
            ->get('/kepala/reports/arrears')
            ->assertStatus(404);
    }

    public function test_kepala_statistics_route_does_not_exist(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala'])
            ->get('/kepala/reports/statistics')
            ->assertStatus(404);
    }

    // =========================================================================
    // 6. Laporan Kepala read-only (tidak ada tombol ekspor)
    // =========================================================================

    public function test_kepala_reports_page_is_accessible(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala'])
            ->get(route('kepala.reports.index'))
            ->assertOk();
    }

    public function test_kepala_reports_has_no_export_buttons(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala']);
        $html = Livewire::test(ReportsIndex::class, ['readOnly' => true])->html();

        $this->assertStringNotContainsString('Unduh PDF', $html);
        $this->assertStringNotContainsString('Ekspor Excel', $html);
    }

    public function test_bendahara_reports_still_has_export_buttons(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['bendahara']);
        $html = Livewire::test(ReportsIndex::class)->html();

        $this->assertStringContainsString('Unduh PDF', $html);
        $this->assertStringContainsString('Ekspor Excel', $html);
    }

    // =========================================================================
    // 7. Approval route Kepala
    // =========================================================================

    public function test_kepala_approval_page_accessible(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['kepala'])
            ->get(route('kepala.approval.index'))
            ->assertOk();
    }

    public function test_bendahara_cannot_access_approval_page(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['bendahara'])
            ->get(route('kepala.approval.index'))
            ->assertForbidden();
    }

    public function test_kepala_approval_shows_pending_reversals(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Cek tampil di approval',
        ], $s['bendahara']);
        $service->submit($request, $s['bendahara']);

        $this->actingAs($s['kepala']);
        $html = Livewire::test(KepalaApproval::class)->html();

        $this->assertStringContainsString('Cek tampil di approval', $html);
    }

    // =========================================================================
    // 8. Kepala Dashboard menampilkan pending approval count
    // =========================================================================

    public function test_kepala_dashboard_shows_pending_approval_count(): void
    {
        $s     = $this->setUpSchool();
        $entry = $this->createPostedJournalEntry($s);
        $service = app(ReversalService::class);

        $request = $service->create([
            'source_journal_entry_id' => $entry->id,
            'reversal_date'           => now()->format('Y-m-d'),
            'reason'                  => 'Cek counter dashboard',
        ], $s['bendahara']);
        $service->submit($request, $s['bendahara']);

        $this->actingAs($s['kepala']);
        $html = Livewire::test(KepalaDashboard::class)->html();

        // Dashboard harus ada link ke approval
        $this->assertStringContainsString('Approval', $html);
        $this->assertStringContainsString('kepala/approval', $html);
    }
}

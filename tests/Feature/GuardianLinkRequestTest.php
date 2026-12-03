<?php

namespace Tests\Feature;

use App\Livewire\GuardianLinkRequests\Index as LinkRequestsIndex;
use App\Livewire\Wali\Students as WaliStudents;
use App\Models\Guardian;
use App\Models\GuardianLinkRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 1c (PRD v1.4 F01, §6.3 no. 5) — permintaan penautan wali-siswa.
 */
class GuardianLinkRequestTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Helper — buat request pending untuk wali baru
    // =========================================================================

    private function makeNewWaliWithPendingRequest(array $s): array
    {
        $newWaliUser = User::factory()->wali()->create();
        $newGuardian = Guardian::create([
            'user_id' => $newWaliUser->id,
            'phone'   => '08500000001',
        ]);
        $request = GuardianLinkRequest::create([
            'guardian_id' => $newGuardian->id,
            'student_id'  => $s['student']->id,
            'status'      => 'pending',
        ]);

        return compact('newWaliUser', 'newGuardian', 'request');
    }

    // =========================================================================
    // Status awal: pending
    // =========================================================================

    public function test_link_request_is_created_with_pending_status(): void
    {
        $s = $this->setUpSchool();
        ['request' => $request] = $this->makeNewWaliWithPendingRequest($s);

        $this->assertSame('pending', $request->status);
        $this->assertTrue($request->isPending());
        $this->assertFalse($request->isApproved());
        $this->assertFalse($request->isRejected());
    }

    // =========================================================================
    // Wali belum bisa lihat siswa sebelum dikonfirmasi
    // =========================================================================

    public function test_wali_cannot_see_student_data_before_confirmation(): void
    {
        $s = $this->setUpSchool();
        ['newWaliUser' => $newWaliUser] = $this->makeNewWaliWithPendingRequest($s);

        // Wali baru belum mempunyai tautan yang disetujui.
        // Halaman Data Anak tidak menampilkan siswa tersebut.
        $this->actingAs($newWaliUser);
        Livewire::test(WaliStudents::class)
            ->assertDontSee($s['student']->name);
    }

    public function test_wali_cannot_see_student_invoices_before_confirmation(): void
    {
        $s   = $this->setUpSchool();
        ['newWaliUser' => $newWaliUser, 'newGuardian' => $newGuardian] =
            $this->makeNewWaliWithPendingRequest($s);

        // Tagihan siswa juga tidak boleh terlihat sebelum tautan disetujui.
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($newWaliUser);
        Livewire::test(\App\Livewire\Wali\Invoices::class)
            ->assertDontSee($invoice->invoice_number);
    }

    // =========================================================================
    // Setelah dikonfirmasi Admin: wali bisa lihat siswa
    // =========================================================================

    public function test_wali_can_see_student_after_admin_approves(): void
    {
        $s = $this->setUpSchool();
        ['newWaliUser' => $newWaliUser, 'newGuardian' => $newGuardian, 'request' => $request] =
            $this->makeNewWaliWithPendingRequest($s);

        // Admin menyetujui melalui komponen Livewire.
        $this->actingAs($s['admin']);
        Livewire::test(LinkRequestsIndex::class)
            ->call('approve', $request->id)
            ->assertHasNoErrors();

        // Status harus berubah menjadi approved.
        $this->assertDatabaseHas('guardian_link_requests', [
            'id'          => $request->id,
            'status'      => 'approved',
            'reviewed_by' => $s['admin']->id,
        ]);

        // Baris di guardian_student harus ada.
        $this->assertDatabaseHas('guardian_student', [
            'guardian_id' => $newGuardian->id,
            'student_id'  => $s['student']->id,
        ]);

        // Wali sekarang dapat melihat siswa.
        $this->actingAs($newWaliUser);
        Livewire::test(WaliStudents::class)
            ->assertSee($s['student']->name);
    }

    public function test_approve_creates_audit_log(): void
    {
        $s = $this->setUpSchool();
        ['request' => $request] = $this->makeNewWaliWithPendingRequest($s);

        $this->actingAs($s['admin']);
        Livewire::test(LinkRequestsIndex::class)
            ->call('approve', $request->id);

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'approve_link_request',
            'user_id'  => $s['admin']->id,
        ]);
    }

    // =========================================================================
    // Penolakan oleh Admin
    // =========================================================================

    public function test_admin_can_reject_link_request_with_notes(): void
    {
        $s = $this->setUpSchool();
        ['newGuardian' => $newGuardian, 'request' => $request] =
            $this->makeNewWaliWithPendingRequest($s);

        $this->actingAs($s['admin']);
        Livewire::test(LinkRequestsIndex::class)
            ->call('openReject', $request->id)
            ->set('rejectionNotes', 'Nomor telepon tidak sesuai data.')
            ->call('reject')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('guardian_link_requests', [
            'id'     => $request->id,
            'status' => 'rejected',
            'notes'  => 'Nomor telepon tidak sesuai data.',
        ]);

        // Tidak ada baris di guardian_student.
        $this->assertDatabaseMissing('guardian_student', [
            'guardian_id' => $newGuardian->id,
            'student_id'  => $s['student']->id,
        ]);
    }

    public function test_reject_requires_notes(): void
    {
        $s = $this->setUpSchool();
        ['request' => $request] = $this->makeNewWaliWithPendingRequest($s);

        $this->actingAs($s['admin']);
        Livewire::test(LinkRequestsIndex::class)
            ->call('openReject', $request->id)
            ->set('rejectionNotes', '')
            ->call('reject')
            ->assertHasErrors(['rejectionNotes']);

        // Status tetap pending.
        $this->assertDatabaseHas('guardian_link_requests', [
            'id'     => $request->id,
            'status' => 'pending',
        ]);
    }

    public function test_reject_creates_audit_log(): void
    {
        $s = $this->setUpSchool();
        ['request' => $request] = $this->makeNewWaliWithPendingRequest($s);

        $this->actingAs($s['admin']);
        Livewire::test(LinkRequestsIndex::class)
            ->call('openReject', $request->id)
            ->set('rejectionNotes', 'Alasan penolakan test.')
            ->call('reject');

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'reject_link_request',
            'user_id'  => $s['admin']->id,
        ]);
    }

    // =========================================================================
    // Hanya Admin yang dapat mengonfirmasi atau menolak
    // =========================================================================

    public function test_bendahara_cannot_access_link_requests_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('guardian-link-requests.index'))
            ->assertStatus(403);
    }

    public function test_wali_cannot_access_link_requests_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('guardian-link-requests.index'))
            ->assertStatus(403);
    }

    public function test_kepala_cannot_access_link_requests_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['kepala'])
            ->get(route('guardian-link-requests.index'))
            ->assertStatus(403);
    }

    public function test_bendahara_cannot_call_approve_action(): void
    {
        $s = $this->setUpSchool();
        ['request' => $request] = $this->makeNewWaliWithPendingRequest($s);

        // Mount sebagai Admin dulu, kemudian ganti sesi ke Bendahara —
        // pola yang sama dengan RbacTest agar hook RequiresAdmin
        // menolak aksi (bukan menolak mount).
        $this->actingAs($s['admin']);
        $component = Livewire::test(LinkRequestsIndex::class);

        $this->actingAs($s['bendahara']);
        $component->call('approve', $request->id)->assertStatus(403);

        // Status tetap pending — aksi ditolak di RequiresAdmin.
        $this->assertDatabaseHas('guardian_link_requests', [
            'id' => $request->id, 'status' => 'pending',
        ]);
    }

    public function test_admin_can_access_link_requests_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin'])
            ->get(route('guardian-link-requests.index'))
            ->assertOk();
    }

    // =========================================================================
    // Wali tidak bisa melihat siswa yang bukan miliknya
    // =========================================================================

    public function test_wali_cannot_see_other_students_even_after_pending_request(): void
    {
        $s = $this->setUpSchool();

        // Buat wali ketiga yang mengajukan penautan ke otherStudent.
        $thirdWaliUser = User::factory()->wali()->create();
        $thirdGuardian = Guardian::create([
            'user_id' => $thirdWaliUser->id,
            'phone'   => '08500000002',
        ]);
        GuardianLinkRequest::create([
            'guardian_id' => $thirdGuardian->id,
            'student_id'  => $s['otherStudent']->id,
            'status'      => 'pending',
        ]);

        // Wali pertama ($waliUser) tidak boleh melihat otherStudent
        // meskipun ada request pending ke siswa tersebut dari wali lain.
        $this->actingAs($s['waliUser']);
        Livewire::test(WaliStudents::class)
            ->assertSee($s['student']->name)        // siswa sendiri
            ->assertDontSee($s['otherStudent']->name); // siswa orang lain
    }

    public function test_wali_cannot_see_students_of_other_wali_after_approval(): void
    {
        $s = $this->setUpSchool();

        // $waliUser sudah terkait dengan $student.
        // $otherWaliUser sudah terkait dengan $otherStudent.
        // Pastikan $waliUser tidak bisa melihat $otherStudent.
        $this->actingAs($s['waliUser']);
        Livewire::test(WaliStudents::class)
            ->assertSee($s['student']->name)
            ->assertDontSee($s['otherStudent']->name);
    }

    // =========================================================================
    // hasPending mencegah duplikat request
    // =========================================================================

    public function test_has_pending_returns_true_for_existing_pending_request(): void
    {
        $s = $this->setUpSchool();
        ['newGuardian' => $newGuardian] = $this->makeNewWaliWithPendingRequest($s);

        $this->assertTrue(
            GuardianLinkRequest::hasPending($newGuardian->id, $s['student']->id)
        );
    }

    public function test_has_pending_returns_false_after_rejection(): void
    {
        $s = $this->setUpSchool();
        ['newGuardian' => $newGuardian, 'request' => $request] =
            $this->makeNewWaliWithPendingRequest($s);

        $request->update(['status' => 'rejected']);

        $this->assertFalse(
            GuardianLinkRequest::hasPending($newGuardian->id, $s['student']->id)
        );
    }
}

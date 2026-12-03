<?php

namespace App\Livewire\GuardianLinkRequests;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\Guardian;
use App\Models\GuardianLinkRequest;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Fase 1c (PRD v1.4 F01) — konfirmasi permintaan penautan wali-siswa.
 *
 * Admin melihat daftar permintaan pending, menyetujui atau menolak
 * (penolakan wajib disertai catatan). Persetujuan otomatis menambahkan
 * baris ke guardian_student.
 */
#[Layout('layouts.app', ['title' => 'Konfirmasi Penautan Wali'])]
class Index extends Component
{
    use RequiresAdmin, WithPagination;

    #[Url(history: true)]
    public string $filterStatus = 'pending';

    public ?int $rejectingId = null;
    public string $rejectionNotes = '';

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    // ---- Setujui ----

    public function approve(int $id): void
    {
        $request = GuardianLinkRequest::with(['guardian.user', 'student'])->find($id);

        if ($request === null || ! $request->isPending()) {
            $this->dispatch('notify', type: 'error', message: 'Permintaan tidak ditemukan atau sudah diproses.');
            return;
        }

        DB::transaction(function () use ($request) {
            // Tandai request approved.
            $request->update([
                'status'      => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            // Tambahkan ke guardian_student jika belum ada.
            $guardian = $request->guardian;
            if (! $guardian->students()->where('students.id', $request->student_id)->exists()) {
                $guardian->students()->attach($request->student_id, ['relationship' => 'orang_tua']);
            }

            AuditLogger::log(
                'approve_link_request',
                $request,
                "Penautan disetujui: wali {$guardian->user->name} → siswa {$request->student->name} ({$request->student->nis})"
            );
        });

        $this->dispatch('notify', type: 'success', message: 'Permintaan penautan disetujui. Wali dapat melihat data siswa.');
    }

    // ---- Tolak ----

    public function openReject(int $id): void
    {
        $request = GuardianLinkRequest::find($id);

        if ($request === null || ! $request->isPending()) {
            $this->dispatch('notify', type: 'error', message: 'Permintaan tidak ditemukan atau sudah diproses.');
            return;
        }

        $this->rejectingId = $id;
        $this->rejectionNotes = '';
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'reject');
    }

    public function reject(): void
    {
        $this->validate(
            ['rejectionNotes' => ['required', 'string', 'max:500']],
            ['rejectionNotes.required' => 'Catatan penolakan wajib diisi.']
        );

        $request = GuardianLinkRequest::with(['guardian.user', 'student'])->find($this->rejectingId);

        if ($request === null || ! $request->isPending()) {
            $this->dispatch('close-modal');
            $this->rejectingId = null;
            return;
        }

        $request->update([
            'status'      => 'rejected',
            'notes'       => $this->rejectionNotes,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        AuditLogger::log(
            'reject_link_request',
            $request,
            "Penautan ditolak: wali {$request->guardian->user->name} → siswa {$request->student->name} ({$request->student->nis}). Alasan: {$this->rejectionNotes}"
        );

        $this->dispatch('close-modal');
        $this->rejectingId = null;
        $this->rejectionNotes = '';
        $this->dispatch('notify', type: 'success', message: 'Permintaan penautan ditolak.');
    }

    // ---- Render ----

    public function render()
    {
        $requests = GuardianLinkRequest::query()
            ->with(['guardian.user', 'student.class', 'reviewer'])
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->orderByDesc('created_at')
            ->paginate(20);

        $pendingCount = GuardianLinkRequest::pending()->count();

        return view('livewire.guardian-link-requests.index', compact('requests', 'pendingCount'));
    }
}

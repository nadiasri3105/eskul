<?php

namespace App\Livewire\Kepala;

use App\Livewire\Concerns\RequiresKepalaSekolah;
use App\Models\ReversalRequest;
use App\Services\ReversalService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/**
 * PRD v1.5 F17 — Approval Kepala Sekolah.
 * Dua tab: Jurnal Pembalik (aktif) dan RKAS (placeholder sampai Fase 5a).
 */
#[Layout('layouts.app', ['title' => 'Approval'])]
class Approval extends Component
{
    use RequiresKepalaSekolah, WithPagination;

    public string $activeTab    = 'reversal';

    // Modal tolak
    public ?int $rejectingId       = null;
    public string $rejectionReason = '';

    public function openReject(int $id): void
    {
        $this->rejectingId     = $id;
        $this->rejectionReason = '';
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'reject');
    }

    public function approve(int $id): void
    {
        $request = ReversalRequest::find($id);
        if (! $request) return;

        try {
            app(ReversalService::class)->approve($request, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'Jurnal pembalik disetujui dan telah diposting.');
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function reject(): void
    {
        $this->validate(
            ['rejectionReason' => ['required', 'string', 'max:1000']],
            ['rejectionReason.required' => 'Alasan penolakan wajib diisi.'],
        );

        $request = ReversalRequest::find($this->rejectingId);
        if (! $request) {
            $this->dispatch('close-modal');
            return;
        }

        try {
            app(ReversalService::class)->reject($request, auth()->user(), $this->rejectionReason);
            $this->dispatch('notify', type: 'success', message: 'Jurnal pembalik ditolak.');
        } catch (ValidationException|RuntimeException $e) {
            $msg = $e instanceof ValidationException
                ? collect($e->errors())->flatten()->first()
                : $e->getMessage();
            $this->dispatch('notify', type: 'error', message: $msg);
            return;
        }

        $this->dispatch('close-modal');
        $this->rejectingId     = null;
        $this->rejectionReason = '';
    }

    public function render()
    {
        $pendingReversals = ReversalRequest::with([
            'sourceEntry.transaction',
            'sourceEntry.lines.account',
            'creator',
        ])->pending()->orderBy('submitted_at')->paginate(10, ['*'], 'pendingPage');

        $historyReversals = ReversalRequest::with(['sourceEntry.transaction', 'creator', 'reviewer'])
            ->whereIn('status', ['disetujui', 'ditolak'])
            ->orderByDesc('reviewed_at')
            ->paginate(10, ['*'], 'historyPage');

        $pendingCount = ReversalRequest::pending()->count();

        return view('livewire.kepala.approval', compact(
            'pendingReversals', 'historyReversals', 'pendingCount'
        ));
    }
}

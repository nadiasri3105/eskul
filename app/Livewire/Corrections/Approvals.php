<?php

namespace App\Livewire\Corrections;

use App\Enums\CorrectionStatus;
use App\Livewire\Concerns\RequiresKepalaSekolah;
use App\Models\TransactionCorrection;
use App\Services\CorrectionService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/**
 * Fase 4 Butir 1 (PRD workflow C) — daftar pengajuan koreksi transaksi
 * untuk Kepala Sekolah: lihat data sebelum/sesudah, setujui atau tolak
 * (alasan penolakan wajib). Kepala Sekolah tidak dapat mengubah
 * transaksi secara langsung; penerapan koreksi sepenuhnya lewat
 * CorrectionService.
 */
#[Layout('layouts.app', ['title' => 'Persetujuan Koreksi'])]
class Approvals extends Component
{
    use RequiresKepalaSekolah, WithPagination;

    /** ID koreksi yang modal tolaknya terbuka. */
    public ?int $rejectingId = null;

    /** Alasan penolakan (wajib). */
    public string $rejectionReason = '';

    public function confirmReject(int $id): void
    {
        $correction = TransactionCorrection::find($id);

        if ($correction === null || ! $correction->isPending()) {
            return;
        }

        $this->rejectingId = $id;
        $this->rejectionReason = '';
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'reject');
    }

    public function approve(int $id): void
    {
        $correction = TransactionCorrection::find($id);

        if ($correction === null) {
            return;
        }

        try {
            app(CorrectionService::class)->approve($correction, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'Koreksi disetujui. Jurnal pembalik'.($correction->data_after !== null ? ' dan pengganti' : '').' telah dicatat.');
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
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

        $correction = TransactionCorrection::find($this->rejectingId);

        if ($correction === null) {
            $this->dispatch('close-modal');
            $this->rejectingId = null;

            return;
        }

        try {
            app(CorrectionService::class)->reject($correction, auth()->user(), $this->rejectionReason);
            $this->dispatch('notify', type: 'success', message: 'Koreksi ditolak. Transaksi tetap memakai data sebelumnya.');
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }

        $this->dispatch('close-modal');
        $this->rejectingId = null;
        $this->rejectionReason = '';
    }

    public function render()
    {
        $pending = TransactionCorrection::query()
            ->with(['transaction.debitAccount', 'transaction.creditAccount', 'proposer'])
            ->where('status', CorrectionStatus::Diajukan->value)
            ->orderBy('id')
            ->paginate(10, ['*'], 'pendingPage');

        $history = TransactionCorrection::query()
            ->with(['transaction', 'proposer', 'reviewer', 'reversalTransaction', 'replacementTransaction'])
            ->whereIn('status', [CorrectionStatus::Disetujui->value, CorrectionStatus::Ditolak->value])
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'historyPage');

        return view('livewire.corrections.approvals', [
            'pending' => $pending,
            'history' => $history,
        ]);
    }
}

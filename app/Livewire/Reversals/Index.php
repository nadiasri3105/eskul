<?php

namespace App\Livewire\Reversals;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\JournalEntry;
use App\Models\ReversalRequest;
use App\Services\ReversalService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/**
 * PRD v1.5 F16 — Menu Jurnal Pembalik untuk Bendahara.
 *
 * Fitur: buat draft, ajukan, batalkan, lihat daftar.
 * Approve/reject ada di Kepala\Approval.
 */
#[Layout('layouts.app', ['title' => 'Jurnal Pembalik'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    // ---- Form buat ----
    public bool $showForm    = false;
    public string $searchEntry = '';
    public ?int $sourceEntryId = null;
    public string $reversalDate = '';
    public string $reason       = '';

    /** Hasil pencarian jurnal (koleksi sementara, tidak dipaginasi). */
    public Collection $entryResults;

    public function boot(): void
    {
        $this->entryResults = collect();
    }

    public function openForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function searchJournals(): void
    {
        $term = trim($this->searchEntry);
        if (mb_strlen($term) < 3) {
            $this->entryResults = collect();
            return;
        }

        $this->entryResults = JournalEntry::with('transaction')
            ->whereHas('transaction', fn ($q) => $q->where('status', 'posted')
                ->where(fn ($q2) => $q2
                    ->where('transaction_number', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                )
            )
            ->orderByDesc('entry_date')
            ->limit(10)
            ->get();
    }

    public function selectEntry(int $id): void
    {
        $this->sourceEntryId = $id;
        $entry = JournalEntry::with('transaction')->find($id);
        $this->searchEntry = $entry?->transaction?->transaction_number.' — '.$entry?->description ?? '';
        $this->entryResults = collect();
    }

    public function save(): void
    {
        $this->validate([
            'sourceEntryId' => ['required', 'integer'],
            'reversalDate'  => ['required', 'date'],
            'reason'        => ['required', 'string', 'min:5'],
        ], [
            'sourceEntryId.required' => 'Pilih jurnal yang akan dibalik.',
            'reversalDate.required'  => 'Tanggal pembalik wajib diisi.',
            'reason.required'        => 'Alasan wajib diisi.',
            'reason.min'             => 'Alasan minimal 5 karakter.',
        ]);

        try {
            app(ReversalService::class)->create([
                'source_journal_entry_id' => $this->sourceEntryId,
                'reversal_date'           => $this->reversalDate,
                'reason'                  => $this->reason,
            ], auth()->user());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $msgs) {
                foreach ($msgs as $msg) {
                    $this->addError($field, $msg);
                }
            }
            return;
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
            return;
        }

        $this->dispatch('notify', type: 'success', message: 'Draft jurnal pembalik disimpan.');
        $this->closeForm();
    }

    public function submit(int $id): void
    {
        $request = ReversalRequest::find($id);
        if (! $request) return;

        try {
            app(ReversalService::class)->submit($request, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'Jurnal pembalik diajukan ke Kepala Sekolah.');
        } catch (ValidationException|RuntimeException $e) {
            $msg = $e instanceof ValidationException
                ? collect($e->errors())->flatten()->first()
                : $e->getMessage();
            $this->dispatch('notify', type: 'error', message: $msg);
        }
    }

    public function cancel(int $id): void
    {
        $request = ReversalRequest::find($id);
        if (! $request) return;

        try {
            app(ReversalService::class)->cancel($request, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'Permintaan jurnal pembalik dibatalkan.');
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $requests = ReversalRequest::with([
            'sourceEntry.transaction',
            'reversalEntry.transaction',
            'creator',
            'reviewer',
        ])
            ->where('created_by', auth()->id())
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.reversals.index', compact('requests'));
    }

    private function resetForm(): void
    {
        $this->searchEntry  = '';
        $this->sourceEntryId = null;
        $this->reversalDate = '';
        $this->reason       = '';
        $this->entryResults = collect();
        $this->resetErrorBag();
    }
}

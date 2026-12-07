<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\AcademicYear;
use App\Models\PeriodClosing;
use App\Services\PeriodClosingService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

/**
 * PRD v1.5 F12 — Tutup Buku (Bendahara).
 * Ditempatkan di menu Laporan sebagai bagian (di-embed atau berdiri sendiri).
 */
#[Layout('layouts.app', ['title' => 'Tutup Buku'])]
class ClosePeriod extends Component
{
    use RequiresBendahara;

    public ?int    $academicYearId = null;
    public string  $month          = '';
    public string  $notes          = '';

    // State validasi
    /** @var string[] */
    public array $validationErrors = [];
    public bool  $canClose         = false;

    // Ringkasan
    public int    $totalPosted  = 0;
    public string $grandDebit   = '0.00';
    public string $grandCredit  = '0.00';
    public int    $draftCount   = 0;

    public ?PeriodClosing $existingClosing = null;

    public function mount(): void
    {
        $this->academicYearId = AcademicYear::active()->first()?->id;
        if ($this->academicYearId && $this->month === '') {
            $this->month = now()->format('Y-m');
        }
        $this->refresh();
    }

    public function updatedAcademicYearId(): void { $this->refresh(); }
    public function updatedMonth(): void          { $this->refresh(); }

    public function refresh(): void
    {
        if (! $this->academicYearId || $this->month === '') {
            $this->validationErrors = [];
            $this->canClose = false;
            return;
        }

        $service = app(PeriodClosingService::class);
        $this->validationErrors = $service->validatePeriod((int) $this->academicYearId, $this->month);
        $this->canClose = empty($this->validationErrors);

        $summary = $service->summary((int) $this->academicYearId, $this->month);
        $this->totalPosted = $summary['totalPosted'];
        $this->grandDebit  = $summary['grandDebit'];
        $this->grandCredit = $summary['grandCredit'];
        $this->draftCount  = $summary['draftCount'];

        $this->existingClosing = PeriodClosing::findForPeriod((int) $this->academicYearId, $this->month);
    }

    public function close(): void
    {
        $this->validate([
            'academicYearId' => ['required', 'integer'],
            'month'          => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ], [
            'academicYearId.required' => 'Tahun ajaran wajib dipilih.',
            'month.required'          => 'Bulan wajib diisi.',
        ]);

        try {
            app(PeriodClosingService::class)->close(
                (int) $this->academicYearId,
                $this->month,
                auth()->user(),
                $this->notes ?: null,
            );
        } catch (ValidationException $e) {
            $this->validationErrors = collect($e->errors())->flatten()->all();
            $this->canClose = false;
            return;
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
            return;
        }

        $this->refresh();
        $this->dispatch('notify', type: 'success', message: "Periode {$this->month} berhasil ditutup.");
        $this->dispatch('close-modal');
    }

    public function render()
    {
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('livewire.reports.close-period', compact('academicYears'));
    }
}

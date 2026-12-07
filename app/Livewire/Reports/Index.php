<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\RequiresBendaharaOrKepala;
use App\Models\AcademicYear;
use App\Models\Invoice;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Fase 4A (PRD v1.4 F11) — Laporan Tagihan.
 * Filter hanya Tahun Ajaran dan Bulan (kelas, jenis, status dihapus).
 * PRD v1.5 F17: Kepala Sekolah bisa lihat tapi tidak bisa ekspor (readOnly).
 */
#[Layout('layouts.app', ['title' => 'Laporan Tagihan'])]
class Index extends Component
{
    use RequiresBendaharaOrKepala, WithPagination;

    public ?int $filterAy = null;
    public string $filterMonth = '';
    /** True = tampilan read-only (Kepala Sekolah). */
    public bool $readOnly = false;

    public function mount(): void
    {
        $this->filterAy = AcademicYear::active()->first()?->id;
    }

    public function updatingFilterAy(): void { $this->resetPage(); }
    public function updatingFilterMonth(): void { $this->resetPage(); }

    protected function baseQuery()
    {
        return Invoice::query()
            ->with(['student.class', 'paymentType', 'academicYear'])
            ->when($this->filterAy, fn ($q) => $q->where('academic_year_id', $this->filterAy))
            ->when($this->filterMonth !== '', function ($q) {
                $q->whereYear('due_date', substr($this->filterMonth, 0, 4))
                  ->whereMonth('due_date', substr($this->filterMonth, 5, 2));
            });
    }

    public function render()
    {
        $query  = $this->baseQuery();
        $invoices = (clone $query)->latest()->paginate(20);

        $totalInvoices  = (clone $query)->sum('amount');
        $totalRemaining = (clone $query)->sum('remaining_amount');
        $count          = (clone $query)->count();
        $invoiceIds     = (clone $query)->pluck('invoices.id');
        $totalPaid      = \App\Models\Payment::verified()
            ->whereHas('invoice', fn ($q) => $q->whereIn('invoices.id', $invoiceIds))
            ->sum('payments.amount');

        return view('livewire.reports.index', [
            'invoices'       => $invoices,
            'totalInvoices'  => $totalInvoices,
            'totalPaid'      => $totalPaid,
            'totalRemaining' => $totalRemaining,
            'count'          => $count,
            'academicYears'  => AcademicYear::orderByDesc('name')->get(),
        ]);
    }
}

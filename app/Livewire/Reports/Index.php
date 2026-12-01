<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\RequiresBendaharaOrKepala;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Laporan Tagihan'])]
class Index extends Component
{
    use RequiresBendaharaOrKepala, WithPagination;

    public ?int $filterAy = null;
    public ?int $filterClass = null;
    public ?int $filterType = null;
    public string $filterStatus = '';

    public function mount(): void
    {
        $this->filterAy = AcademicYear::active()->first()?->id;
    }

    public function updatingFilterAy(): void { $this->resetPage(); }
    public function updatingFilterClass(): void { $this->resetPage(); }
    public function updatingFilterType(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    protected function baseQuery()
    {
        return Invoice::query()
            ->with(['student.class', 'paymentType', 'academicYear'])
            ->when($this->filterAy, fn ($q) => $q->where('academic_year_id', $this->filterAy))
            ->when($this->filterClass, fn ($q) => $q->whereHas('student', fn ($qs) => $qs->where('class_id', $this->filterClass)))
            ->when($this->filterType, fn ($q) => $q->where('payment_type_id', $this->filterType))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus));
    }

    public function render()
    {
        $query = $this->baseQuery();
        $invoices = (clone $query)->latest()->paginate(20);

        $totalInvoices = (clone $query)->sum('amount');
        $totalRemaining = (clone $query)->sum('remaining_amount');
        $count = (clone $query)->count();
        $invoiceIds = (clone $query)->pluck('invoices.id');
        $totalPaid = \App\Models\Payment::verified()->whereHas('invoice', fn ($q) => $q->whereIn('invoices.id', $invoiceIds))->sum('payments.amount');

        return view('livewire.reports.index', [
            'invoices' => $invoices,
            'totalInvoices' => $totalInvoices,
            'totalPaid' => $totalPaid,
            'totalRemaining' => $totalRemaining,
            'count' => $count,
            'academicYears' => AcademicYear::orderByDesc('name')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
            'paymentTypes' => PaymentType::active()->orderBy('name')->get(),
        ]);
    }
}

<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\RequiresBendaharaOrKepala;
use App\Models\AcademicYear;
use App\Models\Payment;
use App\Models\SchoolClass;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Laporan Penerimaan'])]
class Income extends Component
{
    use RequiresBendaharaOrKepala, WithPagination;

    public ?int $filterAy = null;
    public ?int $filterClass = null;
    public string $filterMonth = '';
    public string $filterMethod = '';

    public function mount(): void
    {
        $this->filterAy = AcademicYear::active()->first()?->id;
    }

    public function updatingFilterAy(): void { $this->resetPage(); }
    public function updatingFilterClass(): void { $this->resetPage(); }
    public function updatingFilterMonth(): void { $this->resetPage(); }
    public function updatingFilterMethod(): void { $this->resetPage(); }

    protected function baseQuery()
    {
        return Payment::verified()
            ->with(['invoice.student.class', 'invoice.paymentType', 'submittedBy'])
            ->when($this->filterAy, fn ($q) => $q->whereHas('invoice', fn ($qi) => $qi->where('academic_year_id', $this->filterAy)))
            ->when($this->filterClass, fn ($q) => $q->whereHas('invoice.student', fn ($qs) => $qs->where('class_id', $this->filterClass)))
            ->when($this->filterMonth, fn ($q) => $q->whereYear('payment_date', substr($this->filterMonth, 0, 4))->whereMonth('payment_date', substr($this->filterMonth, 5, 2)))
            ->when($this->filterMethod, fn ($q) => $q->where('payment_method', $this->filterMethod));
    }

    public function render()
    {
        $query = $this->baseQuery();
        $payments = (clone $query)->latest()->paginate(20);

        $total = (clone $query)->sum('amount');
        $count = (clone $query)->count();
        $byMethod = (clone $query)->selectRaw('payment_method, SUM(amount) as total')->groupBy('payment_method')->pluck('total', 'payment_method');

        return view('livewire.reports.income', [
            'payments' => $payments,
            'total' => $total,
            'count' => $count,
            'byMethod' => $byMethod,
            'academicYears' => AcademicYear::orderByDesc('name')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
        ]);
    }
}

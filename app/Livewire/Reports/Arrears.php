<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\RequiresBendaharaOrKepala;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\SchoolClass;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Laporan Tunggakan'])]
class Arrears extends Component
{
    use RequiresBendaharaOrKepala, WithPagination;

    public ?int $filterAy = null;
    public ?int $filterClass = null;

    public function mount(): void
    {
        $this->filterAy = AcademicYear::active()->first()?->id;
    }

    public function updatingFilterAy(): void { $this->resetPage(); }
    public function updatingFilterClass(): void { $this->resetPage(); }

    public function render()
    {
        $query = Invoice::query()
            ->with(['student.class', 'paymentType', 'academicYear'])
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', now()->toDateString())
            ->when($this->filterAy, fn ($q) => $q->where('academic_year_id', $this->filterAy))
            ->when($this->filterClass, fn ($q) => $q->whereHas('student', fn ($qs) => $qs->where('class_id', $this->filterClass)));

        $invoices = (clone $query)->orderBy('due_date')->paginate(20);
        $totalArrears = (clone $query)->sum('remaining_amount');
        $count = (clone $query)->count();
        $studentsCount = (clone $query)->distinct('student_id')->count('student_id');

        return view('livewire.reports.arrears', [
            'invoices' => $invoices,
            'totalArrears' => $totalArrears,
            'count' => $count,
            'studentsCount' => $studentsCount,
            'academicYears' => AcademicYear::orderByDesc('name')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
        ]);
    }
}

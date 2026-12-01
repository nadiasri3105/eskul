<?php

namespace App\Livewire\Invoices;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Tagihan'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public ?int $filterAy = null;

    #[Url(history: true)]
    public ?int $filterType = null;

    #[Url(history: true)]
    public string $filterStatus = '';

    #[Url(history: true)]
    public ?int $filterClass = null;

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterAy(): void { $this->resetPage(); }
    public function updatingFilterType(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterClass(): void { $this->resetPage(); }

    public function mount(): void
    {
        $this->filterAy = AcademicYear::active()->first()?->id;
    }

    public function render()
    {
        $invoices = Invoice::query()
            ->with(['student.class', 'paymentType', 'academicYear'])
            ->when($this->search, function ($q) {
                $q->where('invoice_number', 'like', "%{$this->search}%")
                  ->orWhereHas('student', fn ($qs) => $qs->where('name', 'like', "%{$this->search}%")->orWhere('nis', 'like', "%{$this->search}%"));
            })
            ->when($this->filterAy, fn ($q) => $q->where('academic_year_id', $this->filterAy))
            ->when($this->filterType, fn ($q) => $q->where('payment_type_id', $this->filterType))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterClass, fn ($q) => $q->whereHas('student', fn ($qs) => $qs->where('class_id', $this->filterClass)))
            ->latest()
            ->paginate(15);

        $academicYears = AcademicYear::orderByDesc('name')->get();
        $paymentTypes = PaymentType::active()->orderBy('name')->get();
        $classes = SchoolClass::active()->orderBy('name')->get();

        return view('livewire.invoices.index', compact('invoices', 'academicYears', 'paymentTypes', 'classes'));
    }
}

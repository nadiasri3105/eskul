<?php

namespace App\Livewire\Wali;

use App\Livewire\Concerns\GuardianScoped;
use App\Models\Invoice;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Tagihan Anak'])]
class Invoices extends Component
{
    use GuardianScoped, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function render()
    {
        $studentIds = $this->scopedStudentIds();

        $invoices = Invoice::query()
            ->with(['student.class', 'paymentType'])
            ->whereIn('student_id', $studentIds)
            ->when($this->search, function ($q) {
                $q->where('invoice_number', 'like', "%{$this->search}%")
                  ->orWhereHas('student', fn ($qs) => $qs->where('name', 'like', "%{$this->search}%"));
            })
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->paginate(15);

        return view('livewire.wali.invoices', compact('invoices'));
    }
}

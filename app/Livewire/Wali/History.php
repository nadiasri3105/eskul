<?php

namespace App\Livewire\Wali;

use App\Livewire\Concerns\GuardianScoped;
use App\Models\Payment;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Riwayat Pembayaran'])]
class History extends Component
{
    use GuardianScoped, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public function updatingSearch(): void { $this->resetPage(); }

    public function render()
    {
        $studentIds = $this->scopedStudentIds();

        $payments = Payment::query()
            ->with(['invoice.student.class', 'invoice.paymentType', 'verifications'])
            ->whereHas('invoice', fn ($q) => $q->whereIn('student_id', $studentIds))
            ->when($this->search, function ($q) {
                $q->where('transaction_number', 'like', "%{$this->search}%")
                  ->orWhereHas('invoice.student', fn ($qs) => $qs->where('name', 'like', "%{$this->search}%"));
            })
            ->latest()
            ->paginate(15);

        return view('livewire.wali.history', compact('payments'));
    }
}

<?php

namespace App\Livewire\Invoices;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\Invoice;
use App\Services\PaymentService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Detail Tagihan'])]
class Show extends Component
{
    use RequiresBendahara;

    public Invoice $invoice;

    public function mount(Invoice $invoice): void
    {
        $this->invoice = $invoice->load(['student.class', 'paymentType', 'academicYear', 'createdBy', 'payments.submittedBy', 'payments.verifications.verifiedBy']);
    }

    public function render()
    {
        return view('livewire.invoices.show', ['invoice' => $this->invoice]);
    }
}

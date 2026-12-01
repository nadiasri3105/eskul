<?php

namespace App\Livewire\Wali;

use App\Livewire\Concerns\GuardianScoped;
use App\Models\Invoice;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Detail Tagihan Anak'])]
class InvoiceShow extends Component
{
    use GuardianScoped;

    public Invoice $invoice;

    public function mount(Invoice $invoice): void
    {
        $this->ensureOwnsInvoice($invoice);
        $this->invoice = $invoice->load(['student.class', 'paymentType', 'academicYear', 'payments.submittedBy', 'payments.verifications']);
    }

    public function render()
    {
        return view('livewire.wali.invoice-show', ['invoice' => $this->invoice]);
    }
}

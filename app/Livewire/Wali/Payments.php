<?php

namespace App\Livewire\Wali;

use App\Livewire\Concerns\GuardianScoped;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

#[Layout('layouts.app', ['title' => 'Pembayaran Transfer'])]
class Payments extends Component
{
    use GuardianScoped, WithPagination, WithFileUploads;

    public string $invoiceSearch = '';
    public ?int $selectedInvoiceId = null;
    public ?Invoice $selectedInvoice = null;
    public string $amount = '';
    public $proof = null;
    public string $notes = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    protected function rules(): array
    {
        return [
            'selectedInvoiceId' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function selectInvoice(int $id): void
    {
        $invoice = Invoice::with(['student.class', 'paymentType'])->findOrFail($id);
        $this->ensureOwnsInvoice($invoice);
        $this->selectedInvoiceId = $id;
        $this->selectedInvoice = $invoice;
        $this->amount = (string) ($invoice->remaining_amount ?? '');
        $this->resetErrorBag();
    }

    public function clearSelection(): void
    {
        $this->selectedInvoiceId = null;
        $this->selectedInvoice = null;
        $this->amount = '';
        $this->notes = '';
        $this->proof = null;
        $this->resetErrorBag();
    }

    public function submitTransfer(PaymentService $service): void
    {
        $this->validate();

        try {
            $payment = $service->submitTransfer(
                Invoice::findOrFail($this->selectedInvoiceId),
                (float) $this->amount,
                $this->proof,
                auth()->user(),
                $this->notes ?: null,
            );
            $this->dispatch('notify', type: 'success', message: "Pengajuan transfer {$payment->transaction_number} berhasil dikirim. Menunggu verifikasi bendahara.");
            $this->clearSelection();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $studentIds = $this->scopedStudentIds();

        $invoiceOptions = Invoice::query()
            ->with(['student.class', 'paymentType'])
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->when($this->invoiceSearch, function ($q) {
                $q->where('invoice_number', 'like', "%{$this->invoiceSearch}%")
                  ->orWhereHas('student', fn ($qs) => $qs->where('name', 'like', "%{$this->invoiceSearch}%"));
            })
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        $payments = Payment::query()
            ->with(['invoice.student.class', 'invoice.paymentType'])
            ->where('submitted_by', auth()->id())
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->paginate(10);

        return view('livewire.wali.payments', compact('invoiceOptions', 'payments'));
    }
}

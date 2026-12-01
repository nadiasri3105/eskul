<?php

namespace App\Livewire\Payments;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Pembayaran'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    // Cash recording form
    public string $invoiceSearch = '';
    public ?int $selectedInvoiceId = null;
    public ?Invoice $selectedInvoice = null;
    public string $amount = '';
    public string $notes = '';

    // List filters
    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filterMethod = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    protected function rules(): array
    {
        return [
            'selectedInvoiceId' => ['required', 'exists:invoices,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function mount(): void
    {
        $id = request()->query('invoice');
        if ($id) {
            $this->selectInvoice((int) $id);
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterMethod(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function selectInvoice(int $id): void
    {
        $this->selectedInvoiceId = $id;
        $this->selectedInvoice = Invoice::with(['student.class', 'paymentType'])->find($id);
        $this->amount = (string) ($this->selectedInvoice?->remaining_amount ?? '');
        $this->resetErrorBag();
    }

    public function clearSelection(): void
    {
        $this->selectedInvoiceId = null;
        $this->selectedInvoice = null;
        $this->amount = '';
        $this->notes = '';
        $this->resetErrorBag();
    }

    public function recordCashPayment(PaymentService $service): void
    {
        $this->validate();

        try {
            $payment = $service->recordCashPayment(
                Invoice::findOrFail($this->selectedInvoiceId),
                (float) $this->amount,
                auth()->user(),
                $this->notes ?: null,
            );
            $this->dispatch('notify', type: 'success', message: "Pembayaran tunai {$payment->transaction_number} berhasil dicatat.");
            $this->clearSelection();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $invoiceOptions = Invoice::query()
            ->with(['student.class', 'paymentType'])
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->when($this->invoiceSearch, function ($q) {
                $q->where('invoice_number', 'like', "%{$this->invoiceSearch}%")
                  ->orWhereHas('student', fn ($qs) => $qs->where('name', 'like', "%{$this->invoiceSearch}%")->orWhere('nis', 'like', "%{$this->invoiceSearch}%"));
            })
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        $payments = Payment::query()
            ->with(['invoice.student.class', 'invoice.paymentType', 'submittedBy'])
            ->when($this->search, function ($q) {
                $q->where('transaction_number', 'like', "%{$this->search}%")
                  ->orWhereHas('invoice.student', fn ($qs) => $qs->where('name', 'like', "%{$this->search}%")->orWhere('nis', 'like', "%{$this->search}%"));
            })
            ->when($this->filterMethod, fn ($q) => $q->where('payment_method', $this->filterMethod))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->paginate(15);

        return view('livewire.payments.index', compact('invoiceOptions', 'payments'));
    }
}

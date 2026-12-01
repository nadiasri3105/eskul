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
use RuntimeException;

#[Layout('layouts.app', ['title' => 'Pembayaran'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    // Form pembayaran tunai SPP (Fase 3 Butir 2 Tahap B, opsi A):
    // nominal TIDAK ada di form — dihitung server dari sisa tagihan
    // (PaymentService::recordSppCashPayment).
    public string $invoiceSearch = '';
    public ?int $selectedInvoiceId = null;
    public ?Invoice $selectedInvoice = null;
    public string $notes = '';

    // List filters
    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filterMethod = '';

    #[Url(history: true)]
    public string $filterStatus = '';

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
        // Hanya tagihan yang masih punya sisa; nominal tetap dihitung
        // server saat menyimpan, ini hanya pilihan UI.
        $this->selectedInvoiceId = $id;
        $this->selectedInvoice = Invoice::with(['student.class', 'paymentType'])
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->find($id);
        $this->resetErrorBag();
    }

    public function clearSelection(): void
    {
        $this->selectedInvoiceId = null;
        $this->selectedInvoice = null;
        $this->notes = '';
        $this->resetErrorBag();
    }

    /**
     * Catat pembayaran tunai SPP: penuh sebesar sisa tagihan.
     *
     * Nominal dihitung server di dalam PaymentService (lockForUpdate);
     * client tidak mengirim nominal apa pun. Cegah klik ganda lewat
     * wire:loading, tetapi pengaman sesungguhnya adalah penolakan
     * server (sisa <= 0 / tagihan lunas) — bayar kedua ditolak.
     */
    public function paySppCash(PaymentService $service): void
    {
        $this->validate(
            ['selectedInvoiceId' => ['required', 'integer', 'exists:invoices,id']],
            [
                'selectedInvoiceId.required' => 'Pilih tagihan terlebih dahulu.',
                'selectedInvoiceId.integer' => 'Tagihan tidak valid.',
                'selectedInvoiceId.exists' => 'Tagihan tidak ditemukan.',
            ],
        );

        try {
            $result = $service->recordSppCashPayment(
                Invoice::findOrFail($this->selectedInvoiceId),
                auth()->user(),
                $this->notes !== '' ? $this->notes : null,
            );

            $this->dispatch('notify', type: 'success', message: 'Pembayaran tunai SPP '.$result['payment']->transaction_number.' berhasil dicatat (Rp '.number_format((float) $result['payment']->amount, 0, ',', '.').'), transaksi '.$result['transaction']->transaction_number.' otomatis diposting ke jurnal.');
            $this->clearSelection();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->dispatch('notify', type: 'error', message: $messages[0] ?? 'Pembayaran tidak dapat dicatat.');
            }
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('notify', type: 'error', message: 'Terjadi kesalahan saat mencatat pembayaran. Coba lagi; bila berulang, hubungi admin.');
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

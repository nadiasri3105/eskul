<?php

namespace App\Livewire\Verifications;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.app', ['title' => 'Verifikasi Transfer'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    public ?int $rejectPaymentId = null;
    public string $rejectionReason = '';

    #[Url(history: true)]
    public string $filterStatus = 'pending';

    protected $paginationTheme = 'tailwind';

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function approve(int $id, PaymentService $service): void
    {
        try {
            $payment = $service->verifyTransfer(Payment::findOrFail($id), auth()->user());
            $this->dispatch('notify', type: 'success', message: "Pembayaran {$payment->transaction_number} berhasil diverifikasi.");
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->dispatch('notify', type: 'error', message: $messages[0] ?? 'Validasi gagal.');
            }
        } catch (RuntimeException $e) {
            // Mis. kegagalan penomoran bukti transaksi saat verifikasi;
            // ditampilkan sebagai pesan, bukan error 500.
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function openReject(int $id): void
    {
        $this->rejectPaymentId = $id;
        $this->rejectionReason = '';
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'reject');
    }

    public function reject(PaymentService $service): void
    {
        $this->validate(['rejectionReason' => ['required', 'string', 'max:500']]);

        try {
            $payment = $service->rejectTransfer(Payment::findOrFail($this->rejectPaymentId), auth()->user(), $this->rejectionReason);
            $this->dispatch('close-modal');
            $this->dispatch('notify', type: 'success', message: "Pembayaran {$payment->transaction_number} ditolak.");
            $this->reset(['rejectPaymentId', 'rejectionReason']);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $payments = Payment::query()
            ->with(['invoice.student.class', 'invoice.paymentType', 'submittedBy'])
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->paginate(15);

        $pendingCount = Payment::pending()->count();

        return view('livewire.verifications.index', compact('payments', 'pendingCount'));
    }
}

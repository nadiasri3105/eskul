<?php

namespace App\Livewire\Wali;

use App\Livewire\Concerns\GuardianScoped;
use App\Models\Invoice;
use App\Models\SchoolSetting;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Fase 2b (PRD v1.4 F08) — Tagihan + Pembayaran Wali terpadu.
 *
 * Menu Pembayaran terpisah dihapus; semua alur ada di sini.
 * Wali dapat memilih satu atau lebih tagihan belum lunas,
 * memilih metode (Transfer/QRIS), dan mengunggah bukti.
 * Satu payment dibuat per tagihan (loop dalam satu DB transaction).
 */
#[Layout('layouts.app', ['title' => 'Tagihan'])]
class Invoices extends Component
{
    use GuardianScoped, WithPagination, WithFileUploads;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    // ---- State pembayaran ----

    /** ID tagihan yang dipilih untuk dibayar. @var int[] */
    public array $selectedIds = [];

    /** Metode yang dipilih: 'transfer' atau 'qris'. */
    public string $payMethod = '';

    /** Bukti pembayaran. */
    public $proof = null;

    public string $notes = '';

    public bool $showPayModal = false;

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    // ---- Buka modal ----

    /**
     * Buka modal bayar untuk satu tagihan tertentu (tombol Bayar per baris).
     * PRD v1.5 F08: alur bayar per tagihan.
     */
    public function openPayForInvoice(int $invoiceId, string $method): void
    {
        $studentIds = $this->scopedStudentIds();
        $invoice = Invoice::where('id', $invoiceId)
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->first();

        if (! $invoice) {
            $this->dispatch('notify', type: 'error', message: 'Tagihan tidak valid atau sudah lunas.');
            return;
        }

        $this->selectedIds = [$invoiceId];
        $this->payMethod   = $method;
        $this->proof       = null;
        $this->notes       = '';
        $this->showPayModal = true;
        $this->resetErrorBag();
    }

    public function openPayModal(string $method): void
    {
        if (empty($this->selectedIds)) {
            $this->dispatch('notify', type: 'error', message: 'Pilih minimal satu tagihan terlebih dahulu.');
            return;
        }

        // Validasi backend: semua tagihan milik wali ini dan belum lunas.
        $studentIds = $this->scopedStudentIds();
        $invoices = Invoice::whereIn('id', $this->selectedIds)
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->get();

        if ($invoices->count() !== count($this->selectedIds)) {
            $this->dispatch('notify', type: 'error', message: 'Satu atau lebih tagihan tidak valid atau sudah lunas.');
            $this->selectedIds = [];
            return;
        }

        $this->payMethod   = $method;
        $this->proof       = null;
        $this->notes       = '';
        $this->showPayModal = true;
        $this->resetErrorBag();
    }

    public function closePayModal(): void
    {
        $this->showPayModal = false;
        $this->proof        = null;
        $this->notes        = '';
        $this->resetErrorBag();
    }

    // ---- Submit pembayaran ----

    public function submitPayment(PaymentService $service): void
    {
        $this->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'proof.required' => 'Bukti pembayaran wajib diunggah.',
            'proof.mimes'    => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'proof.max'      => 'Ukuran bukti maksimal 2 MB.',
        ]);

        $studentIds = $this->scopedStudentIds();

        // Validasi ulang di backend.
        $invoices = Invoice::whereIn('id', $this->selectedIds)
            ->whereIn('student_id', $studentIds)
            ->whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->get();

        if ($invoices->isEmpty()) {
            $this->dispatch('notify', type: 'error', message: 'Tidak ada tagihan valid untuk dibayar.');
            $this->closePayModal();
            return;
        }

        $wali   = auth()->user();
        $method = $this->payMethod === 'qris' ? 'qris' : 'transfer';
        $count  = 0;

        try {
            DB::transaction(function () use ($invoices, $service, $wali, $method, &$count) {
                foreach ($invoices as $invoice) {
                    $amount = (float) $invoice->remaining_amount;
                    // submitTransfer sebenarnya universal (menyimpan proof & pending).
                    // PRD minta satu payment per tagihan; payment_method dibedakan.
                    $service->submitTransferWithMethod($invoice, $amount, $this->proof, $wali, $method, $this->notes ?: null);
                    $count++;
                }
            });

            $this->dispatch('notify', type: 'success', message: "{$count} tagihan berhasil diajukan. Menunggu verifikasi Bendahara.");
            $this->selectedIds = [];
            $this->closePayModal();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $messages) {
                $this->dispatch('notify', type: 'error', message: $messages[0]);
            }
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: 'Gagal mengajukan pembayaran: '.$e->getMessage());
        }
    }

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

        // Total tagihan belum lunas yang dipilih.
        $selectedInvoices = [];
        $selectedTotal    = 0;
        if (! empty($this->selectedIds)) {
            $selectedInvoices = Invoice::whereIn('id', $this->selectedIds)
                ->whereIn('student_id', $studentIds)
                ->get();
            $selectedTotal = $selectedInvoices->sum('remaining_amount');
        }

        return view('livewire.wali.invoices', [
            'invoices'         => $invoices,
            'selectedInvoices' => $selectedInvoices,
            'selectedTotal'    => $selectedTotal,
            'bankName'         => SchoolSetting::getValue(SchoolSetting::BANK_NAME,    '—'),
            'bankAccount'      => SchoolSetting::getValue(SchoolSetting::BANK_ACCOUNT, '—'),
            'bankHolder'       => SchoolSetting::getValue(SchoolSetting::BANK_HOLDER,  '—'),
            'qrisPath'         => SchoolSetting::getValue(SchoolSetting::QRIS_IMAGE_PATH),
        ]);
    }
}

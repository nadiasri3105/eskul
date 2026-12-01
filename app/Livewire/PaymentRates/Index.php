<?php

namespace App\Livewire\PaymentRates;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AcademicYear;
use App\Models\PaymentRate;
use App\Models\PaymentType;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Tarif Pembayaran'])]
class Index extends Component
{
    use RequiresAdmin, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public ?int $editingId = null;
    public ?int $payment_type_id = null;
    public ?int $academic_year_id = null;
    public ?int $entry_year = null;
    public string $amount = '';
    public ?string $effective_date = null;
    public ?string $end_date = null;
    public bool $is_active = true;
    public ?int $deleteId = null;

    protected function rules(): array
    {
        return [
            'payment_type_id' => ['required', 'exists:payment_types,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'entry_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'effective_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'is_active' => ['boolean'],
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->academic_year_id = AcademicYear::active()->first()?->id;
        $this->dispatch('open-modal', name: 'form');
    }

    public function edit(int $id): void
    {
        $rate = PaymentRate::findOrFail($id);
        $this->editingId = $id;
        $this->payment_type_id = $rate->payment_type_id;
        $this->academic_year_id = $rate->academic_year_id;
        $this->entry_year = $rate->entry_year;
        $this->amount = $rate->amount;
        $this->effective_date = $rate->effective_date?->format('Y-m-d');
        $this->end_date = $rate->end_date?->format('Y-m-d');
        $this->is_active = (bool) $rate->is_active;
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        $validated = $this->validate();
        $validated['amount'] = (float) $validated['amount'];
        $validated['entry_year'] = $validated['entry_year'] ?: null;
        $validated['end_date'] = $validated['end_date'] ?: null;

        if ($this->editingId) {
            $rate = PaymentRate::findOrFail($this->editingId);

            // PRD F07: nominal tarif yang sudah dipakai tagihan terkunci.
            if ($rate->isUsedByInvoices() && $validated['amount'] !== (float) $rate->amount) {
                $this->addError('amount', 'Nominal tarif tidak dapat diubah karena sudah digunakan pada tagihan yang telah terbit. Nonaktifkan tarif ini dan buat tarif baru untuk nominal yang berbeda.');
                return;
            }

            try {
                $rate->update($validated);
            } catch (\App\Exceptions\RateLockedException $e) {
                $this->addError('amount', $e->getMessage());
                return;
            }
            AuditLogger::log('update_payment_rate', $rate, "Mengubah tarif {$rate->paymentType->name} menjadi ".number_format($rate->amount, 0, ',', '.'));
        } else {
            $rate = PaymentRate::create($validated);
            AuditLogger::log('create_payment_rate', $rate, "Menambah tarif {$rate->paymentType->name} sebesar ".number_format($rate->amount, 0, ',', '.'));
        }

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Tarif berhasil disimpan.');
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->dispatch('open-modal', name: 'delete');
    }

    public function destroy(): void
    {
        $rate = PaymentRate::findOrFail($this->deleteId);
        $label = $rate->paymentType->name.' ('.number_format($rate->amount, 0, ',', '.').')';
        $rate->delete();
        AuditLogger::log('delete_payment_rate', null, "Menghapus tarif {$label}");
        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Tarif dihapus.');
        $this->deleteId = null;
    }

    public function render()
    {
        $rates = PaymentRate::query()
            ->with(['paymentType', 'academicYear'])
            ->when($this->search, function ($q) {
                $q->whereHas('paymentType', fn ($qt) => $qt->where('name', 'like', "%{$this->search}%"))
                  ->orWhere('amount', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(12);

        $paymentTypes = PaymentType::active()->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('livewire.payment-rates.index', compact('rates', 'paymentTypes', 'academicYears'))
            ->with('entryYears', $this->entryYearOptions());
    }

    /**
     * Daftar angkatan (tahun masuk) untuk pilihan form, berbasis tahun
     * mulai tahun ajaran aktif.
     *
     * @return array<int, int>
     */
    protected function entryYearOptions(): array
    {
        $start = (int) (AcademicYear::active()->first()?->start_date?->year ?? now()->year);

        return range($start + 1, $start - 8);
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->payment_type_id = null;
        $this->academic_year_id = null;
        $this->entry_year = null;
        $this->amount = '';
        $this->effective_date = null;
        $this->end_date = null;
        $this->is_active = true;
        $this->resetErrorBag();
    }
}

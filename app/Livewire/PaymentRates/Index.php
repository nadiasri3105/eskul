<?php

namespace App\Livewire\PaymentRates;

use App\Models\AcademicYear;
use App\Models\PaymentRate;
use App\Models\PaymentType;
use App\Models\SchoolClass;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Tarif Pembayaran'])]
class Index extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public ?int $editingId = null;
    public ?int $payment_type_id = null;
    public ?int $academic_year_id = null;
    public ?int $class_id = null;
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
            'class_id' => ['nullable', 'exists:classes,id'],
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
        $this->class_id = $rate->class_id;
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
        $validated['class_id'] = $validated['class_id'] ?: null;
        $validated['end_date'] = $validated['end_date'] ?: null;

        if ($this->editingId) {
            $rate = PaymentRate::findOrFail($this->editingId);
            $rate->update($validated);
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
            ->with(['paymentType', 'academicYear', 'class'])
            ->when($this->search, function ($q) {
                $q->whereHas('paymentType', fn ($qt) => $qt->where('name', 'like', "%{$this->search}%"))
                  ->orWhere('amount', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(12);

        $paymentTypes = PaymentType::active()->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('name')->get();
        $classes = SchoolClass::active()->orderBy('name')->get();

        return view('livewire.payment-rates.index', compact('rates', 'paymentTypes', 'academicYears', 'classes'));
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->payment_type_id = null;
        $this->academic_year_id = null;
        $this->class_id = null;
        $this->amount = '';
        $this->effective_date = null;
        $this->end_date = null;
        $this->is_active = true;
        $this->resetErrorBag();
    }
}

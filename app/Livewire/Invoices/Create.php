<?php

namespace App\Livewire\Invoices;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\AcademicYear;
use App\Models\PaymentType;
use App\Models\Student;
use App\Services\InvoiceService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Buat Tagihan'])]
class Create extends Component
{
    use RequiresBendahara;

    public bool $bulk = false;

    public ?int $student_id = null;
    public ?int $payment_type_id = null;
    public ?int $academic_year_id = null;
    public ?int $entry_year = null;
    public string $period = '';
    public ?string $due_date = null;
    public string $amount = '';
    public string $notes = '';

    protected function rules(): array
    {
        return [
            'payment_type_id' => ['required', 'exists:payment_types,id'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'period' => ['required', 'string', 'max:40'],
            'due_date' => ['required', 'date'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
            'entry_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'student_id' => ['nullable', 'exists:students,id'],
        ];
    }

    public function mount(): void
    {
        $this->academic_year_id = AcademicYear::active()->first()?->id;
        $this->due_date = now()->addMonth()->format('Y-m-d');
    }

    public function save(InvoiceService $service)
    {
        $this->validate();

        if (! $this->bulk) {
            $this->validate(['student_id' => ['required', 'exists:students,id']]);
        }

        $data = [
            'payment_type_id' => $this->payment_type_id,
            'academic_year_id' => $this->academic_year_id,
            'period' => $this->period,
            'due_date' => $this->due_date,
            'notes' => $this->notes ?: null,
            'amount' => $this->amount !== '' ? $this->amount : null,
        ];

        try {
            if ($this->bulk) {
                $data['entry_year'] = $this->entry_year ?: null;
                $result = $service->generateForPeriod($data, auth()->user());
                $this->dispatch('notify', type: 'success', message: "Generate tagihan selesai: {$result['created']} dibuat, {$result['skipped']} dilewati.");
            } else {
                $data['student_id'] = $this->student_id;
                $invoice = $service->create($data, auth()->user());
                $this->dispatch('notify', type: 'success', message: "Tagihan {$invoice->invoice_number} berhasil dibuat.");
            }

            return $this->redirect(route('invoices.index'), navigate: false);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: 'Gagal membuat tagihan: '.$e->getMessage());
        }
    }

    public function render()
    {
        $students = Student::active()->orderBy('name')->get();
        $paymentTypes = PaymentType::active()->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('name')->get();
        $entryYears = range($this->defaultEntryYear() + 1, $this->defaultEntryYear() - 8);

        return view('livewire.invoices.create', compact('students', 'paymentTypes', 'academicYears', 'entryYears'));
    }

    protected function defaultEntryYear(): int
    {
        return (int) (AcademicYear::active()->first()?->start_date?->year ?? now()->year);
    }
}

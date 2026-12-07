<?php

namespace App\Livewire\Invoices;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\AcademicYear;
use App\Models\PaymentType;
use App\Models\Student;
use App\Services\InvoiceService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Fase 3 (PRD v1.4 F07) — Buat Tagihan.
 *
 * Perubahan v1.4:
 * - Jenis pembayaran berupa array checkbox (bukan dropdown tunggal).
 * - Contoh periode diganti "Juli 2026".
 * - Mode massal: checkbox sasaran "Siswa aktif Beasiswa" dan/atau "Siswa aktif Reguler".
 * - Satu tagihan dibuat per siswa per jenis yang dipilih.
 *
 * Asumsi (PRD §6.3): siswa Beasiswa mendapat tagihan dengan tarif yang sama
 * dengan Reguler; tidak ada diskon. Catat sebagai asumsi sampai dikonfirmasi.
 */
#[Layout('layouts.app', ['title' => 'Buat Tagihan'])]
class Create extends Component
{
    use RequiresBendahara;

    public bool $bulk = false;

    // Single-student mode
    public ?int $student_id = null;

    // Baru: multi-jenis pembayaran (checkbox)
    /** @var int[] */
    public array $payment_type_ids = [];

    public ?int $academic_year_id = null;
    public ?int $entry_year = null;
    public string $period = '';
    public ?string $due_date = null;
    public string $amount = '';
    public string $notes = '';

    // Bulk: sasaran kategori
    public bool $targetReguler  = true;
    public bool $targetBeasiswa = true;

    protected function rules(): array
    {
        return [
            'payment_type_ids'   => ['required', 'array', 'min:1'],
            'payment_type_ids.*' => ['exists:payment_types,id'],
            'academic_year_id'   => ['required', 'exists:academic_years,id'],
            'period'             => ['required', 'string', 'max:40'],
            'due_date'           => ['required', 'date'],
            'amount'             => ['nullable', 'numeric', 'min:0.01'],
            'notes'              => ['nullable', 'string', 'max:500'],
            'entry_year'         => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'student_id'         => ['nullable', 'exists:students,id'],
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

        if (! $this->bulk && (! $this->targetReguler && ! $this->targetBeasiswa)) {
            $this->dispatch('notify', type: 'error', message: 'Pilih minimal satu sasaran kategori siswa.');
            return;
        }

        $baseData = [
            'academic_year_id' => $this->academic_year_id,
            'period'           => $this->period,
            'due_date'         => $this->due_date,
            'notes'            => $this->notes ?: null,
            'amount'           => $this->amount !== '' ? $this->amount : null,
        ];

        try {
            $totalCreated  = 0;
            $totalSkipped  = 0;

            foreach ($this->payment_type_ids as $typeId) {
                $data = $baseData + ['payment_type_id' => $typeId];

                if ($this->bulk) {
                    $data['entry_year']        = $this->entry_year ?: null;
                    $data['target_reguler']    = $this->targetReguler;
                    $data['target_beasiswa']   = $this->targetBeasiswa;
                    $result = $service->generateForPeriodFiltered($data, auth()->user());
                    $totalCreated += $result['created'];
                    $totalSkipped += $result['skipped'];
                } else {
                    $data['student_id'] = $this->student_id;
                    $service->create($data, auth()->user());
                    $totalCreated++;
                }
            }

            if ($this->bulk) {
                $this->dispatch('notify', type: 'success', message: "Generate tagihan selesai: {$totalCreated} dibuat, {$totalSkipped} dilewati.");
            } else {
                $this->dispatch('notify', type: 'success', message: "{$totalCreated} tagihan berhasil dibuat.");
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
        $students     = Student::active()->orderBy('name')->get();
        $paymentTypes = PaymentType::active()->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('name')->get();
        $entryYears   = range($this->defaultEntryYear() + 1, $this->defaultEntryYear() - 8);

        // Jumlah siswa aktif per kategori untuk ringkasan di mode massal (PRD v1.5 F07)
        $countReguler  = $this->bulk
            ? Student::query()
                ->where('status', 'aktif')
                ->where('category', 'reguler')
                ->when($this->entry_year, fn ($q) => $q->where('entry_year', $this->entry_year))
                ->count()
            : 0;
        $countBeasiswa = $this->bulk
            ? Student::query()
                ->where('status', 'aktif')
                ->where('category', 'beasiswa')
                ->when($this->entry_year, fn ($q) => $q->where('entry_year', $this->entry_year))
                ->count()
            : 0;

        return view('livewire.invoices.create', compact(
            'students', 'paymentTypes', 'academicYears', 'entryYears',
            'countReguler', 'countBeasiswa'
        ));
    }

    protected function defaultEntryYear(): int
    {
        return (int) (AcademicYear::active()->first()?->start_date?->year ?? now()->year);
    }
}

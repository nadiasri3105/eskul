<?php

namespace App\Livewire\AcademicYears;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AcademicYear;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Tahun Ajaran'])]
class Index extends Component
{
    use RequiresAdmin, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public ?int $editingId = null;
    public string $name = '';
    public string $semester = 'Ganjil';
    public ?string $start_date = null;
    public ?string $end_date = null;
    public bool $is_active = false;
    public ?int $deleteId = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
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
        $this->dispatch('open-modal', name: 'form');
    }

    public function edit(int $id): void
    {
        $ay = AcademicYear::findOrFail($id);
        $this->editingId = $id;
        $this->name = $ay->name;
        $this->semester = $ay->semester;
        $this->start_date = $ay->start_date?->format('Y-m-d');
        $this->end_date = $ay->end_date?->format('Y-m-d');
        $this->is_active = (bool) $ay->is_active;
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        $validated = $this->validate();

        DB::transaction(function () use ($validated) {
            // Only one active academic year at a time.
            if ($validated['is_active']) {
                AcademicYear::where('is_active', true)->update(['is_active' => false]);
            }

            if ($this->editingId) {
                $ay = AcademicYear::findOrFail($this->editingId);
                $ay->update($validated);
                AuditLogger::log('update_academic_year', $ay, "Mengubah tahun ajaran {$ay->name} ({$ay->semester})");
            } else {
                $ay = AcademicYear::create($validated);
                AuditLogger::log('create_academic_year', $ay, "Menambah tahun ajaran {$ay->name} ({$ay->semester})");
            }
        });

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Tahun ajaran berhasil disimpan.');
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->dispatch('open-modal', name: 'delete');
    }

    public function destroy(): void
    {
        try {
            $ay = AcademicYear::findOrFail($this->deleteId);
            $label = $ay->name.' ('.$ay->semester.')';
            $ay->delete();
            AuditLogger::log('delete_academic_year', null, "Menghapus tahun ajaran {$label}");
            $this->dispatch('notify', type: 'success', message: 'Tahun ajaran dihapus.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->dispatch('notify', type: 'error', message: 'Tahun ajaran tidak dapat dihapus karena masih memiliki data terkait (kelas/tarif/tagihan).');
        }

        $this->dispatch('close-modal');
        $this->deleteId = null;
    }

    public function render()
    {
        $years = AcademicYear::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(12);

        return view('livewire.academic-years.index', compact('years'));
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->semester = 'Ganjil';
        $this->start_date = null;
        $this->end_date = null;
        $this->is_active = false;
        $this->resetErrorBag();
    }
}

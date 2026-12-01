<?php

namespace App\Livewire\Classes;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Data Kelas'])]
class Index extends Component
{
    use RequiresAdmin, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public ?int $editingId = null;
    public string $name = '';
    public string $grade = 'X';
    public ?int $academic_year_id = null;
    public bool $is_active = true;
    public ?int $deleteId = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'grade' => ['required', 'string', 'max:5'],
            'academic_year_id' => ['required', 'exists:academic_years,id'],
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
        $class = SchoolClass::findOrFail($id);
        $this->editingId = $id;
        $this->name = $class->name;
        $this->grade = $class->grade;
        $this->academic_year_id = $class->academic_year_id;
        $this->is_active = (bool) $class->is_active;
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        $validated = $this->validate();

        if ($this->editingId) {
            $class = SchoolClass::findOrFail($this->editingId);
            $class->update($validated);
            AuditLogger::log('update_class', $class, "Mengubah kelas {$class->name}");
        } else {
            $class = SchoolClass::create($validated);
            AuditLogger::log('create_class', $class, "Menambah kelas {$class->name}");
        }

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Kelas berhasil disimpan.');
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
            $class = SchoolClass::findOrFail($this->deleteId);
            $name = $class->name;
            $class->delete();
            AuditLogger::log('delete_class', null, "Menghapus kelas {$name}");
            $this->dispatch('notify', type: 'success', message: 'Kelas dihapus.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->dispatch('notify', type: 'error', message: 'Kelas tidak dapat dihapus karena masih memiliki siswa/tarif terkait.');
        }

        $this->dispatch('close-modal');
        $this->deleteId = null;
    }

    public function render()
    {
        $classes = SchoolClass::query()
            ->with('academicYear')
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('grade', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(12);

        $academicYears = AcademicYear::orderByDesc('name')->get();

        return view('livewire.classes.index', compact('classes', 'academicYears'));
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->grade = 'X';
        $this->academic_year_id = null;
        $this->is_active = true;
        $this->resetErrorBag();
    }
}

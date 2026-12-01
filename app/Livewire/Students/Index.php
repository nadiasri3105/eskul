<?php

namespace App\Livewire\Students;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AuditLogger;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Data Siswa'])]
class Index extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public ?int $filterClass = null;

    #[Url(history: true)]
    public string $filterStatus = '';

    public ?int $editingId = null;
    public string $nis = '';
    public string $name = '';
    public string $gender = 'L';
    public ?int $class_id = null;
    public ?int $academic_year_id = null;
    public string $status = 'aktif';
    public string $address = '';
    public string $phone = '';
    public array $guardianIds = [];
    public ?int $deleteId = null;

    protected function rules(): array
    {
        return [
            'nis' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:L,P'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'status' => ['required', 'in:aktif,nonaktif,lulus'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'guardianIds' => ['array'],
            'guardianIds.*' => ['exists:guardians,id'],
        ];
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterClass(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->resetForm();
        $this->academic_year_id = AcademicYear::active()->first()?->id;
        $this->dispatch('open-modal', name: 'form');
    }

    public function edit(int $id): void
    {
        $student = Student::with('guardians')->findOrFail($id);
        $this->editingId = $id;
        $this->nis = $student->nis;
        $this->name = $student->name;
        $this->gender = $student->gender;
        $this->class_id = $student->class_id;
        $this->academic_year_id = $student->academic_year_id;
        $this->status = $student->status;
        $this->address = $student->address ?? '';
        $this->phone = $student->phone ?? '';
        $this->guardianIds = $student->guardians->pluck('id')->map(fn ($v) => (string) $v)->toArray();
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        $nisRule = ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($this->editingId)];
        $this->validate();
        $this->validateOnly('nis', ['nis' => $nisRule]);

        $data = [
            'nis' => $this->nis,
            'name' => $this->name,
            'gender' => $this->gender,
            'class_id' => $this->class_id ?: null,
            'academic_year_id' => $this->academic_year_id ?: null,
            'status' => $this->status,
            'address' => $this->address ?: null,
            'phone' => $this->phone ?: null,
        ];

        if ($this->editingId) {
            $student = Student::findOrFail($this->editingId);
            $student->update($data);
            $student->guardians()->sync($this->guardianIds);
            AuditLogger::log('update_student', $student, "Mengubah data siswa {$student->name} ({$student->nis})");
        } else {
            $student = Student::create($data);
            $student->guardians()->sync($this->guardianIds);
            AuditLogger::log('create_student', $student, "Menambah data siswa {$student->name} ({$student->nis})");
        }

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Data siswa berhasil disimpan.');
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
            $student = Student::findOrFail($this->deleteId);
            $name = $student->name;
            $student->delete();
            AuditLogger::log('delete_student', null, "Menghapus data siswa {$name}");
            $this->dispatch('notify', type: 'success', message: 'Data siswa dihapus.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->dispatch('notify', type: 'error', message: 'Data siswa tidak dapat dihapus karena masih memiliki tagihan/pembayaran terkait.');
        }

        $this->dispatch('close-modal');
        $this->deleteId = null;
    }

    public function render()
    {
        $students = Student::query()
            ->with(['class', 'guardians.user'])
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('nis', 'like', "%{$this->search}%"))
            ->when($this->filterClass, fn ($q) => $q->where('class_id', $this->filterClass))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->paginate(15);

        $classes = SchoolClass::active()->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('name')->get();
        $guardians = Guardian::with('user')->get()->mapWithKeys(fn ($g) => [$g->id => $g->user->name.' ('.$g->user->email.')']);

        return view('livewire.students.index', compact('students', 'classes', 'academicYears', 'guardians'));
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->nis = '';
        $this->name = '';
        $this->gender = 'L';
        $this->class_id = null;
        $this->academic_year_id = null;
        $this->status = 'aktif';
        $this->address = '';
        $this->phone = '';
        $this->guardianIds = [];
        $this->resetErrorBag();
    }
}

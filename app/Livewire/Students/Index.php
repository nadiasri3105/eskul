<?php

namespace App\Livewire\Students;

use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Livewire\Concerns\RequiresAdmin;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Data Siswa'])]
class Index extends Component
{
    use RequiresAdmin, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public ?int $filterClass = null;

    #[Url(history: true)]
    public string $filterEntryYear = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    public ?int $editingId = null;
    public string $nis = '';
    public string $name = '';
    public string $gender = 'L';
    public ?int $class_id = null;
    public ?int $academic_year_id = null;
    public ?int $entry_year = null;
    public string $status = 'aktif';
    public string $address = '';
    public string $phone = '';
    public array $guardianIds = [];
    public string $guardianSearch = '';
    public ?int $deleteId = null;

    protected function rules(): array
    {
        return [
            'nis' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:L,P'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'entry_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => 'required|in:aktif,tidak_aktif',
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'guardianIds' => ['array'],
            'guardianIds.*' => ['exists:guardians,id'],
        ];
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterClass(): void { $this->resetPage(); }
    public function updatingFilterEntryYear(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }

    public function create(): void
    {
        $this->resetForm();
        $this->academic_year_id = AcademicYear::active()->first()?->id;
        $this->entry_year = $this->defaultEntryYear();
        $this->dispatch('open-modal', name: 'form');
    }

    /**
     * Tahun masuk default: tahun mulai tahun ajaran aktif.
     */
    protected function defaultEntryYear(): int
    {
        return (int) (AcademicYear::active()->first()?->start_date?->year ?? now()->year);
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
        $this->entry_year = $student->entry_year ?? $this->defaultEntryYear();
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
            'entry_year' => (int) $this->entry_year,
            'status' => $this->status,
            'address' => $this->address ?: null,
            'phone' => $this->phone ?: null,
        ];

        if ($this->editingId) {
            $student = Student::with('class')->findOrFail($this->editingId);
            $oldClassId = $student->class_id;
            $oldStatus = $student->status;
            $oldClass = $student->class?->name ?? 'tanpa kelas';
            $student->update($data);
            $oldGuardianIds = $student->guardians->pluck('id')->all();
            $student->guardians()->sync($this->guardianIds);
            AuditLogger::log('update_student', $student, "Mengubah data siswa {$student->name} ({$student->nis})");

            if (array_map('strval', $oldGuardianIds) !== array_map('strval', $this->guardianIds)) {
                AuditLogger::log(
                    'link_student_guardian',
                    $student,
                    'Tautan wali siswa '.$student->name." ({$student->nis}) diubah dari ".count($oldGuardianIds)
                    .' menjadi '.count($this->guardianIds).' wali'
                );
            }

            if ($oldClassId !== $student->class_id) {
                $newClass = $student->fresh()->class?->name ?? 'tanpa kelas';
                AuditLogger::log(
                    'update_student_class',
                    $student,
                    "Kelas siswa {$student->name} ({$student->nis}) diubah dari {$oldClass} ke {$newClass}"
                );
            }
            if ($oldStatus !== $student->status) {
                AuditLogger::log(
                    'update_student_status',
                    $student,
                    "Status siswa {$student->name} ({$student->nis}) diubah dari {$oldStatus} ke {$student->status}"
                );
            }
        } else {
            $student = Student::create($data);
            $student->guardians()->sync($this->guardianIds);
            AuditLogger::log('create_student', $student, "Menambah data siswa {$student->name} ({$student->nis})");
            if ($this->guardianIds !== []) {
                AuditLogger::log(
                    'link_student_guardian',
                    $student,
                    "Siswa {$student->name} ({$student->nis}) ditautkan ke ".count($this->guardianIds).' wali'
                );
            }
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
            ->when($this->filterEntryYear !== '', fn ($q) => $q->where('entry_year', (int) $this->filterEntryYear))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->latest()
            ->paginate(15);

        $classes = SchoolClass::active()->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('name')->get();
        $entryYears = range($this->defaultEntryYear() + 1, $this->defaultEntryYear() - 8);
        $guardianOptions = $this->guardianOptions();

        return view('livewire.students.index', compact('students', 'classes', 'academicYears', 'entryYears', 'guardianOptions'));
    }

    /**
     * Opsi wali untuk penautan: hasil pencarian nama/email, ditambah
     * wali yang sudah terpilih agar tetap terlihat di form.
     *
     * @return \Illuminate\Support\Collection<int, array{id: int, name: string, email: string}>
     */
    protected function guardianOptions()
    {
        $selected = array_map('intval', $this->guardianIds);
        $term = trim($this->guardianSearch);

        return Guardian::query()
            ->join('users', 'users.id', '=', 'guardians.user_id')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('users.name', 'like', "%{$term}%")
                        ->orWhere('users.email', 'like', "%{$term}%");
                });
            })
            ->when($selected !== [], fn ($q) => $q->orWhereIn('guardians.id', $selected))
            ->orderBy('users.name')
            ->limit(25)
            ->get(['guardians.id', 'users.name', 'users.email'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'name' => $row->name, 'email' => $row->email]);
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->nis = '';
        $this->name = '';
        $this->gender = 'L';
        $this->class_id = null;
        $this->academic_year_id = null;
        $this->entry_year = null;
        $this->status = 'aktif';
        $this->address = '';
        $this->phone = '';
        $this->guardianIds = [];
        $this->guardianSearch = '';
        $this->resetErrorBag();
    }
}

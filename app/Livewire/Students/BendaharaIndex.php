<?php

namespace App\Livewire\Students;

use App\Livewire\Concerns\RequiresBendahara;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Fase 2A (PRD v1.4 F03 butir 10) — tampilan Data Siswa untuk Bendahara.
 *
 * Hanya baca; menampilkan Kategori Siswa (Reguler/Beasiswa).
 * Tidak ada tombol Tambah, Edit, atau Hapus.
 */
#[Layout('layouts.app', ['title' => 'Data Siswa'])]
class BendaharaIndex extends Component
{
    use RequiresBendahara, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public ?int $filterClass = null;

    #[Url(history: true)]
    public string $filterCategory = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    #[Url(history: true)]
    public string $filterEntryYear = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingFilterClass(): void { $this->resetPage(); }
    public function updatingFilterCategory(): void { $this->resetPage(); }
    public function updatingFilterStatus(): void { $this->resetPage(); }
    public function updatingFilterEntryYear(): void { $this->resetPage(); }

    public function render()
    {
        $defaultEntryYear = (int) (AcademicYear::active()->first()?->start_date?->year ?? now()->year);

        $students = Student::query()
            ->with('class')
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('nis', 'like', "%{$this->search}%"))
            ->when($this->filterClass, fn ($q) => $q->where('class_id', $this->filterClass))
            ->when($this->filterCategory !== '', fn ($q) => $q->where('category', $this->filterCategory))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterEntryYear !== '', fn ($q) => $q->where('entry_year', (int) $this->filterEntryYear))
            ->orderBy('name')
            ->paginate(15);

        $classes = SchoolClass::active()->orderBy('name')->get();
        $entryYears = range($defaultEntryYear + 1, $defaultEntryYear - 8);

        return view('livewire.students.bendahara-index', compact('students', 'classes', 'entryYears'));
    }
}

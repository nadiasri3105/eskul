<?php

namespace App\Livewire\Students;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Butir Fase 1/5 — kenaikan kelas massal (PRD F03).
 *
 * Alur: pilih kelas asal -> daftar siswa aktif -> keputusan per siswa
 * (naik / tinggal kelas / tidak melanjutkan) -> ringkasan -> simpan
 * dalam satu transaksi. Siswa yang tidak melanjutkan menjadi Tidak Aktif.
 */
#[Layout('layouts.app', ['title' => 'Kenaikan Kelas'])]
class Promotion extends Component
{
    use RequiresAdmin;

    public const STEP_SELECT = 'select';
    public const STEP_REVIEW = 'review';
    public const STEP_CONFIRM = 'confirm';

    public ?int $sourceClassId = null;

    /** @var array<int, array{id: int, nis: string, name: string, decision: string, target_class_id: ?int}> */
    public array $rows = [];

    public string $step = self::STEP_SELECT;

    public function loadStudents(): void
    {
        $this->validate(['sourceClassId' => ['required', 'integer', 'exists:classes,id']]);

        $class = SchoolClass::findOrFail($this->sourceClassId);
        $students = Student::where('class_id', $class->id)
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get();

        if ($students->isEmpty()) {
            $this->dispatch('notify', type: 'warning', message: 'Tidak ada siswa aktif di kelas tersebut.');
            return;
        }

        // PRD v1.4 F03 butir 4: kelas XII default "Tidak Melanjutkan",
        // kelas X dan XI default "Naik Kelas". Admin tetap bisa mengubah.
        $defaultDecision = $class->grade === 'XII' ? 'tidak_melanjutkan' : 'naik';
        $defaultTargetClass = $defaultDecision === 'naik' ? $this->suggestNextClass($class) : null;

        $this->rows = $students->map(fn (Student $student) => [
            'id' => $student->id,
            'nis' => $student->nis,
            'name' => $student->name,
            'decision' => $defaultDecision,
            'target_class_id' => $defaultTargetClass,
        ])->all();

        $this->step = self::STEP_REVIEW;
    }

    public function backToSelect(): void
    {
        $this->step = self::STEP_SELECT;
        $this->rows = [];
    }

    public function backToReview(): void
    {
        $this->step = self::STEP_REVIEW;
    }

    /**
     * Validasi keputusan per siswa, lalu tampilkan ringkasan konfirmasi.
     */
    public function review(): void
    {
        if (! $this->validateDecisions()) {
            return;
        }

        $this->step = self::STEP_CONFIRM;
    }

    /**
     * Simpan semua perubahan kelas/status dalam satu transaksi.
     */
    public function save(): void
    {
        if (! $this->validateDecisions()) {
            return;
        }

        $sourceClass = SchoolClass::with('academicYear')->findOrFail($this->sourceClassId);
        $classes = SchoolClass::whereIn('id', collect($this->rows)->pluck('target_class_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($sourceClass, $classes) {
            foreach ($this->rows as $row) {
                $student = Student::lockForUpdate()->findOrFail($row['id']);

                if ($row['decision'] === 'naik') {
                    $target = $classes->get($row['target_class_id']);
                    $student->update(['class_id' => $target->id]);
                    AuditLogger::log(
                        'promote_student',
                        $student,
                        "Kenaikan kelas: {$student->name} ({$student->nis}) naik dari {$sourceClass->name} ke {$target->name}"
                    );
                } elseif ($row['decision'] === 'tinggal') {
                    AuditLogger::log(
                        'promote_student',
                        $student,
                        "Kenaikan kelas: {$student->name} ({$student->nis}) tinggal kelas di {$sourceClass->name}"
                    );
                } else {
                    $student->update(['status' => 'tidak_aktif']);
                    AuditLogger::log(
                        'promote_student',
                        $student,
                        "Kenaikan kelas: {$student->name} ({$student->nis}) tidak melanjutkan dari {$sourceClass->name}, status menjadi Tidak Aktif"
                    );
                }
            }
        });

        $this->dispatch('notify', type: 'success', message: 'Kenaikan kelas berhasil disimpan.');
        $this->backToSelect();
        $this->sourceClassId = null;
    }

    /**
     * Ringkasan keputusan untuk langkah konfirmasi.
     */
    public function summary(): array
    {
        $classes = SchoolClass::whereIn('id', collect($this->rows)->pluck('target_class_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        return collect($this->rows)->map(fn ($row) => $row + [
            'decision_label' => match ($row['decision']) {
                'naik' => 'Naik ke '.($classes->get($row['target_class_id'])?->name ?? '-'),
                'tinggal' => 'Tinggal kelas',
                default => 'Tidak melanjutkan (Tidak Aktif)',
            },
        ])->all();
    }

    public function render()
    {
        $classes = SchoolClass::active()->with('academicYear')->orderBy('grade')->orderBy('name')->get();

        return view('livewire.students.promotion', [
            'classes' => $classes,
            'sourceClass' => $this->sourceClassId ? SchoolClass::find($this->sourceClassId) : null,
            'summary' => $this->step === self::STEP_CONFIRM ? $this->summary() : [],
        ]);
    }

    /**
     * Validasi keputusan per siswa. True jika semua valid.
     */
    protected function validateDecisions(): bool
    {
        $errors = [];
        foreach ($this->rows as $index => $row) {
            if (! in_array($row['decision'], ['naik', 'tinggal', 'tidak_melanjutkan'], true)) {
                $errors["rows.{$index}.decision"] = 'Keputusan tidak valid.';
            }
            if ($row['decision'] === 'naik'
                && (! $row['target_class_id'] || ! SchoolClass::whereKey($row['target_class_id'])->exists())) {
                $errors["rows.{$index}.target_class_id"] = 'Kelas tujuan wajib dipilih untuk siswa yang naik.';
            }
            if ($row['decision'] === 'naik' && (int) $row['target_class_id'] === (int) $this->sourceClassId) {
                $errors["rows.{$index}.target_class_id"] = 'Kelas tujuan tidak boleh sama dengan kelas asal (gunakan Tinggal Kelas).';
            }
        }

        if ($errors === []) {
            $this->resetErrorBag();

            return true;
        }

        $this->resetErrorBag();
        foreach ($errors as $key => $message) {
            $this->addError($key, $message);
        }

        if ($this->step === self::STEP_CONFIRM) {
            $this->step = self::STEP_REVIEW;
        }

        return false;
    }

    /**
     * Saran kelas tujuan: kelas tingkat berikutnya dengan nama serupa
     * (mis. "X IPA 1" -> "XI IPA 1"). Null jika tidak ada kandidat tunggal.
     */
    protected function suggestNextClass(SchoolClass $class): ?int
    {
        $nextGrade = match ($class->grade) {
            'X' => 'XI',
            'XI' => 'XII',
            default => null,
        };

        if ($nextGrade === null) {
            return null;
        }

        $suffix = trim((string) preg_replace('/^'.preg_quote($class->grade, '/').'\s*/', '', $class->name));

        $candidates = SchoolClass::active()
            ->where('grade', $nextGrade)
            ->when($suffix !== '', fn ($q) => $q->where('name', 'like', "%{$suffix}%"))
            ->get();

        return $candidates->count() === 1 ? $candidates->first()->id : null;
    }
}

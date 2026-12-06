<?php

namespace App\Livewire\Auth;

use App\Enums\Role;
use App\Models\Guardian;
use App\Models\GuardianLinkRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Throttle;
use Livewire\Component;

/**
 * Fase 1c (PRD v1.4 F01) — Pendaftaran mandiri Orang Tua/Wali.
 *
 * Alur:
 * 1. Orang Tua mengisi nama, nomor telepon, email, password, konfirmasi
 *    password, dan minimal satu siswa (nama siswa dengan autocomplete).
 * 2. Sistem membuat User (role wali) + Guardian + satu GuardianLinkRequest
 *    per siswa, semua dalam satu transaksi DB.
 * 3. Status penautan 'pending' — Admin mengonfirmasi di halaman
 *    GuardianLinkRequests\Index.
 * 4. Sebelum dikonfirmasi, Orang Tua bisa login tapi belum melihat data siswa.
 *
 * Keamanan:
 * - Rate limiting pada submit (5 percobaan / menit per IP).
 * - Autocomplete siswa: minimal 3 karakter, maksimal 8 hasil, hanya
 *   nama + kelas (tanpa NIS/data pribadi lain), dibatasi RateLimiter
 *   terpisah (20 req / menit per IP).
 * - Validasi email unik, password strength lewat Laravel Password rules.
 * - Backend mencegah siswa yang tidak ada atau sudah ditautkan / pending.
 */
#[Layout('layouts.guest')]
class Register extends Component
{
    // ---- Field form utama ----
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Daftar siswa yang ditambahkan.
     * Setiap elemen: ['search' => string, 'student_id' => int|null, 'student_name' => string, 'student_class' => string]
     *
     * @var array<int, array{search: string, student_id: int|null, student_name: string, student_class: string}>
     */
    public array $students = [
        ['search' => '', 'student_id' => null, 'student_name' => '', 'student_class' => ''],
    ];

    /**
     * Hasil autocomplete per baris siswa: ['suggestions' => [...], 'open' => bool]
     *
     * @var array<int, array{suggestions: array, open: bool}>
     */
    public array $autocomplete = [
        ['suggestions' => [], 'open' => false],
    ];

    // ---- Tambah / hapus baris siswa ----

    public function addStudent(): void
    {
        if (count($this->students) >= 10) {
            return; // Batas wajar; mencegah spam baris.
        }
        $this->students[] = ['search' => '', 'student_id' => null, 'student_name' => '', 'student_class' => ''];
        $this->autocomplete[] = ['suggestions' => [], 'open' => false];
    }

    public function removeStudent(int $index): void
    {
        if (count($this->students) <= 1) {
            return; // Minimal satu baris.
        }
        array_splice($this->students, $index, 1);
        array_splice($this->autocomplete, $index, 1);
        // Reindex agar Livewire tidak bingung.
        $this->students = array_values($this->students);
        $this->autocomplete = array_values($this->autocomplete);
    }

    /**
     * Autocomplete nama siswa aktif.
     *
     * Rate limit: 20 permintaan / menit per IP (mencegah enumerasi data siswa).
     * Minimal 3 karakter, maksimal 8 hasil, hanya nama + kelas.
     */
    public function searchStudents(int $index): void
    {
        $term = trim($this->students[$index]['search'] ?? '');

        // Reset jika terlalu pendek.
        if (mb_strlen($term) < 3) {
            $this->autocomplete[$index] = ['suggestions' => [], 'open' => false];
            return;
        }

        // Rate limit autocomplete per IP.
        $key = 'register-autocomplete:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->autocomplete[$index] = ['suggestions' => [], 'open' => false];
            return;
        }
        RateLimiter::hit($key, 60);

        $suggestions = Student::query()
            ->where('status', 'aktif')
            ->where('name', 'like', "%{$term}%")
            ->with('class:id,name')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'class_id'])
            ->map(fn ($s) => [
                'id'    => $s->id,
                'name'  => $s->name,
                'class' => $s->class?->name ?? '—',
            ])
            ->all();

        $this->autocomplete[$index] = [
            'suggestions' => $suggestions,
            'open'        => count($suggestions) > 0,
        ];
    }

    /** Pilih siswa dari daftar saran. */
    public function selectStudent(int $index, int $studentId, string $studentName, string $studentClass): void
    {
        $this->students[$index]['student_id']    = $studentId;
        $this->students[$index]['student_name']  = $studentName;
        $this->students[$index]['student_class'] = $studentClass;
        $this->students[$index]['search']        = $studentName;
        $this->autocomplete[$index]              = ['suggestions' => [], 'open' => false];
    }

    /** Lifecycle hook: dipanggil otomatis saat students.*.search berubah via wire:model.live. */
    public function updatedStudents(mixed $value, string $key): void
    {
        // $key berformat "0.search", "1.search", dll.
        if (str_ends_with($key, '.search')) {
            $index = (int) explode('.', $key)[0];
            $this->searchStudents($index);
        }
    }

    /** Batalkan pilihan siswa pada satu baris. */
    public function clearStudent(int $index): void
    {
        $this->students[$index] = ['search' => '', 'student_id' => null, 'student_name' => '', 'student_class' => ''];
        $this->autocomplete[$index] = ['suggestions' => [], 'open' => false];
    }

    // ---- Submit ----

    public function register(): mixed
    {
        // Rate limit submit pendaftaran: 5 kali per menit per IP.
        $throttleKey = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$seconds} detik.",
            ]);
        }
        RateLimiter::hit($throttleKey, 60);

        $this->validate($this->validationRules(), $this->validationMessages());

        // Validasi backend: setiap baris siswa harus dipilih dari data aktual.
        $studentIds = [];
        foreach ($this->students as $i => $row) {
            $sid = (int) ($row['student_id'] ?? 0);
            if (! $sid || ! Student::where('id', $sid)->where('status', 'aktif')->exists()) {
                $this->addError("students.{$i}.search", 'Pilih siswa dari daftar rekomendasi.');
                return null;
            }
            if (in_array($sid, $studentIds, true)) {
                $this->addError("students.{$i}.search", 'Siswa ini sudah ditambahkan pada baris lain.');
                return null;
            }
            $studentIds[] = $sid;
        }

        // Semua valid — buat User + Guardian + GuardianLinkRequest dalam satu transaksi.
        DB::transaction(function () use ($studentIds) {
            $user = User::create([
                'name'     => trim($this->name),
                'email'    => trim($this->email),
                'password' => Hash::make($this->password),
                'role'     => Role::Wali->value,
            ]);

            $guardian = Guardian::create([
                'user_id' => $user->id,
                'phone'   => trim($this->phone),
            ]);

            foreach ($studentIds as $sid) {
                // Hanya buat jika belum ada permintaan pending/approved untuk pasangan ini.
                if (! GuardianLinkRequest::hasPending($guardian->id, $sid)) {
                    GuardianLinkRequest::create([
                        'guardian_id' => $guardian->id,
                        'student_id'  => $sid,
                        'status'      => 'pending',
                    ]);
                }
            }

            AuditLogger::log('register', $guardian, "Orang Tua/Wali {$user->name} mendaftar akun baru dengan ".count($studentIds).' permintaan penautan siswa', $user);
        });

        RateLimiter::clear($throttleKey);

        session()->flash('register_success', 'Pendaftaran berhasil. Silakan masuk dan tunggu konfirmasi Admin untuk melihat data siswa.');

        return redirect()->route('login');
    }

    // ---- Render ----

    public function render()
    {
        return view('livewire.auth.register');
    }

    // ---- Helpers ----

    protected function validationRules(): array
    {
        return [
            'name'                  => ['required', 'string', 'max:120'],
            'phone'                 => ['required', 'string', 'max:30'],
            'email'                 => ['required', 'email', 'max:191', 'unique:users,email'],
            'password'              => ['required', 'confirmed', Password::min(8)],
            'students'              => ['required', 'array', 'min:1', 'max:10'],
            'students.*.student_id' => ['required', 'integer'],
        ];
    }

    protected function validationMessages(): array
    {
        return [
            'name.required'                  => 'Nama lengkap wajib diisi.',
            'name.max'                       => 'Nama terlalu panjang (maks. 120 karakter).',
            'phone.required'                 => 'Nomor telepon wajib diisi.',
            'phone.max'                      => 'Nomor telepon terlalu panjang.',
            'email.required'                 => 'Email wajib diisi.',
            'email.email'                    => 'Format email tidak valid.',
            'email.unique'                   => 'Email sudah terdaftar. Gunakan email lain atau langsung masuk.',
            'password.required'              => 'Kata sandi wajib diisi.',
            'password.confirmed'             => 'Konfirmasi kata sandi tidak cocok.',
            'password.min'                   => 'Kata sandi minimal 8 karakter.',
            'students.required'              => 'Tambahkan minimal satu anak.',
            'students.min'                   => 'Tambahkan minimal satu anak.',
            'students.*.student_id.required' => 'Pilih nama siswa dari daftar rekomendasi.',
            'students.*.student_id.integer'  => 'Data siswa tidak valid.',
        ];
    }
}

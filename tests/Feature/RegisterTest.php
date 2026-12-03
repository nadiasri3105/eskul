<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 1c (PRD v1.4 F01) — pendaftaran mandiri Orang Tua/Wali.
 */
class RegisterTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Halaman pendaftaran
    // =========================================================================

    public function test_register_page_is_accessible_to_guests(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_register_page_is_not_accessible_to_authenticated_users(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])->get(route('register'))->assertRedirect();
    }

    // =========================================================================
    // Pendaftaran sukses
    // =========================================================================

    public function test_registration_succeeds_with_valid_data_and_one_student(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Orang Tua Baru')
            ->set('phone', '08123456789')
            ->set('email', 'orangtua@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->set('students.0.search', $s['student']->name)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        // User dan guardian terbuat.
        $this->assertDatabaseHas('users', [
            'email' => 'orangtua@test.com',
            'role' => 'wali',
        ]);
        $user = User::where('email', 'orangtua@test.com')->first();
        $this->assertDatabaseHas('guardians', ['user_id' => $user->id, 'phone' => '08123456789']);

        // Permintaan penautan terbuat dengan status pending.
        $guardian = Guardian::where('user_id', $user->id)->first();
        $this->assertDatabaseHas('guardian_link_requests', [
            'guardian_id' => $guardian->id,
            'student_id'  => $s['student']->id,
            'status'      => 'pending',
        ]);
    }

    public function test_registration_succeeds_with_multiple_students(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Orang Tua Dua Anak')
            ->set('phone', '08199999999')
            ->set('email', 'dua.anak@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->set('students.0.search', $s['student']->name)
            ->call('addStudent')
            ->set('students.1.student_id', $s['otherStudent']->id)
            ->set('students.1.search', $s['otherStudent']->name)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        $user    = User::where('email', 'dua.anak@test.com')->first();
        $guardian = Guardian::where('user_id', $user->id)->first();

        $this->assertDatabaseHas('guardian_link_requests', [
            'guardian_id' => $guardian->id,
            'student_id'  => $s['student']->id,
            'status'      => 'pending',
        ]);
        $this->assertDatabaseHas('guardian_link_requests', [
            'guardian_id' => $guardian->id,
            'student_id'  => $s['otherStudent']->id,
            'status'      => 'pending',
        ]);
    }

    public function test_registration_creates_audit_log(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Orang Tua Audit')
            ->set('phone', '08111111111')
            ->set('email', 'audit@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->set('students.0.search', $s['student']->name)
            ->call('register');

        $this->assertDatabaseHas('activity_logs', ['activity' => 'register']);
    }

    // =========================================================================
    // Validasi gagal — field kosong
    // =========================================================================

    public function test_registration_fails_when_name_is_empty(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', '')
            ->set('phone', '081')
            ->set('email', 'x@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->call('register')
            ->assertHasErrors(['name']);
    }

    public function test_registration_fails_when_phone_is_empty(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '')
            ->set('email', 'x@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->call('register')
            ->assertHasErrors(['phone']);
    }

    public function test_registration_fails_when_email_is_empty(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '081')
            ->set('email', '')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->call('register')
            ->assertHasErrors(['email']);
    }

    public function test_registration_fails_when_password_is_empty(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '081')
            ->set('email', 'x@test.com')
            ->set('password', '')
            ->call('register')
            ->assertHasErrors(['password']);
    }

    public function test_registration_fails_when_password_too_short(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '081')
            ->set('email', 'x@test.com')
            ->set('password', 'short')
            ->set('password_confirmation', 'short')
            ->set('students.0.student_id', $s['student']->id)
            ->call('register')
            ->assertHasErrors(['password']);
    }

    public function test_registration_fails_when_passwords_do_not_match(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '081')
            ->set('email', 'x@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'different456')
            ->set('students.0.student_id', $s['student']->id)
            ->call('register')
            ->assertHasErrors(['password']);
    }

    // =========================================================================
    // Validasi gagal — email duplikat
    // =========================================================================

    public function test_registration_fails_when_email_already_taken(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Duplikat Email')
            ->set('phone', '081')
            ->set('email', $s['waliUser']->email) // email sudah dipakai
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->call('register')
            ->assertHasErrors(['email']);

        // Tidak ada user/guardian baru.
        $this->assertSame(
            1,
            User::where('email', $s['waliUser']->email)->count()
        );
    }

    // =========================================================================
    // Validasi gagal — siswa tidak ada pada data siswa
    // =========================================================================

    public function test_registration_fails_when_student_id_is_null(): void
    {
        $s = $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '081')
            ->set('email', 'x@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', null) // tidak dipilih
            ->call('register')
            ->assertHasErrors(['students.0.student_id']);

        $this->assertDatabaseMissing('users', ['email' => 'x@test.com']);
    }

    public function test_registration_fails_when_student_id_does_not_exist(): void
    {
        $s = $this->setUpSchool();

        // Siswa ID 99999 tidak ada di database.
        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '081')
            ->set('email', 'x@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', 99999)
            ->set('students.0.search', 'Tidak Ada')
            ->call('register')
            // Backend menolak karena siswa tidak aktif / tidak ada.
            ->assertHasErrors(['students.0.search']);

        $this->assertDatabaseMissing('users', ['email' => 'x@test.com']);
    }

    public function test_registration_fails_when_student_is_inactive(): void
    {
        $s = $this->setUpSchool();

        // Nonaktifkan siswa, lalu coba daftarkan.
        $s['student']->update(['status' => 'tidak_aktif']);

        Livewire::test(Register::class)
            ->set('name', 'Test')
            ->set('phone', '081')
            ->set('email', 'x@test.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('students.0.student_id', $s['student']->id)
            ->set('students.0.search', $s['student']->name)
            ->call('register')
            ->assertHasErrors(['students.0.search']);

        $this->assertDatabaseMissing('users', ['email' => 'x@test.com']);
    }

    // =========================================================================
    // Autocomplete nama siswa
    // =========================================================================

    public function test_autocomplete_returns_empty_when_query_is_less_than_3_chars(): void
    {
        $this->setUpSchool();

        // 2 karakter — tidak boleh mengembalikan saran.
        Livewire::test(Register::class)
            ->set('students.0.search', 'An') // "An" = 2 karakter
            ->call('searchStudents', 0)
            ->assertSet('autocomplete.0.suggestions', [])
            ->assertSet('autocomplete.0.open', false);
    }

    public function test_autocomplete_returns_results_for_3_or_more_chars(): void
    {
        $s = $this->setUpSchool();

        // "And" = 3 karakter, harus menemukan "Andi Saputra".
        $component = Livewire::test(Register::class)
            ->set('students.0.search', 'And')
            ->call('searchStudents', 0);

        $suggestions = $component->get('autocomplete.0.suggestions');
        $this->assertNotEmpty($suggestions);

        // Hanya berisi nama dan kelas — tidak ada NIS, email, dsb.
        $this->assertArrayHasKey('name', $suggestions[0]);
        $this->assertArrayHasKey('class', $suggestions[0]);
        $this->assertArrayNotHasKey('nis', $suggestions[0]);
        $this->assertArrayNotHasKey('email', $suggestions[0]);
        $this->assertArrayNotHasKey('phone', $suggestions[0]);
        $this->assertArrayNotHasKey('status', $suggestions[0]);
    }

    public function test_autocomplete_results_are_limited_to_8(): void
    {
        $s = $this->setUpSchool();

        // Buat 10 siswa aktif dengan nama yang cocok.
        for ($i = 1; $i <= 10; $i++) {
            Student::create([
                'nis'              => "LIMIT{$i}",
                'name'             => "Siswa Banyak {$i}",
                'gender'           => 'L',
                'class_id'         => $s['class']->id,
                'academic_year_id' => $s['ay']->id,
                'entry_year'       => 2026,
                'status'           => 'aktif',
            ]);
        }

        $component = Livewire::test(Register::class)
            ->set('students.0.search', 'Siswa Banyak')
            ->call('searchStudents', 0);

        $suggestions = $component->get('autocomplete.0.suggestions');
        $this->assertLessThanOrEqual(8, count($suggestions));
    }

    public function test_autocomplete_does_not_return_inactive_students(): void
    {
        $s = $this->setUpSchool();

        $s['student']->update(['status' => 'tidak_aktif']);

        $component = Livewire::test(Register::class)
            ->set('students.0.search', 'Andi')
            ->call('searchStudents', 0);

        $suggestions = $component->get('autocomplete.0.suggestions');
        $names = array_column($suggestions, 'name');
        $this->assertNotContains('Andi Saputra', $names);
    }

    public function test_autocomplete_respects_rate_limit(): void
    {
        $this->setUpSchool();

        // Isi bucket rate limiter autocomplete (20/menit per IP).
        RateLimiter::clear('register-autocomplete:127.0.0.1');
        for ($i = 0; $i < 20; $i++) {
            RateLimiter::hit('register-autocomplete:127.0.0.1', 60);
        }

        // Panggilan ke-21 harus mengembalikan kosong (rate limited).
        $component = Livewire::test(Register::class)
            ->set('students.0.search', 'Andi')
            ->call('searchStudents', 0);

        $this->assertEmpty($component->get('autocomplete.0.suggestions'));
        $this->assertFalse($component->get('autocomplete.0.open'));

        RateLimiter::clear('register-autocomplete:127.0.0.1');
    }
}

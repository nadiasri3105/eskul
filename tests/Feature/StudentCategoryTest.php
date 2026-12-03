<?php

namespace Tests\Feature;

use App\Livewire\Students\Index as StudentsIndex;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 1a (PRD v1.4 F03, butir 7) — kolom kategori siswa.
 */
class StudentCategoryTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Default reguler
    // =========================================================================

    public function test_new_student_defaults_to_reguler_category(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', '20260099')
            ->set('name', 'Siswa Default')
            ->set('gender', 'L')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            // 'category' tidak diset secara eksplisit — harus default 'reguler'
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'nis'      => '20260099',
            'category' => 'reguler',
        ]);
    }

    public function test_student_can_be_saved_as_beasiswa(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', '20260100')
            ->set('name', 'Siswa Beasiswa')
            ->set('gender', 'P')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->set('category', 'beasiswa')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'nis'      => '20260100',
            'category' => 'beasiswa',
        ]);
    }

    public function test_category_reguler_is_valid(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', '20260101')
            ->set('name', 'Siswa Reguler')
            ->set('gender', 'L')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->set('category', 'reguler')
            ->call('save')
            ->assertHasNoErrors();
    }

    // =========================================================================
    // Nilai selain reguler/beasiswa ditolak
    // =========================================================================

    public function test_invalid_category_value_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', '20260102')
            ->set('name', 'Siswa Kategori Salah')
            ->set('gender', 'L')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->set('category', 'premium')   // nilai tidak valid
            ->call('save')
            ->assertHasErrors(['category']);

        $this->assertDatabaseMissing('students', ['nis' => '20260102']);
    }

    public function test_empty_category_is_rejected(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', '20260103')
            ->set('name', 'Siswa Tanpa Kategori')
            ->set('gender', 'L')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->set('category', '')           // kosong
            ->call('save')
            ->assertHasErrors(['category']);

        $this->assertDatabaseMissing('students', ['nis' => '20260103']);
    }

    // =========================================================================
    // Filter kategori pada daftar siswa
    // =========================================================================

    public function test_student_list_can_be_filtered_by_category(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        // Buat siswa beasiswa.
        Student::create([
            'nis'              => 'BWS001',
            'name'             => 'Siswa Beasiswa Filter',
            'gender'           => 'P',
            'class_id'         => $s['class']->id,
            'academic_year_id' => $s['ay']->id,
            'entry_year'       => 2026,
            'status'           => 'aktif',
            'category'         => 'beasiswa',
        ]);

        // Filter beasiswa: hanya tampilkan siswa beasiswa.
        Livewire::test(StudentsIndex::class)
            ->set('filterCategory', 'beasiswa')
            ->assertSee('Siswa Beasiswa Filter')
            ->assertDontSee('Andi Saputra');   // reguler

        // Filter reguler: hanya tampilkan siswa reguler.
        Livewire::test(StudentsIndex::class)
            ->set('filterCategory', 'reguler')
            ->assertSee('Andi Saputra')
            ->assertDontSee('Siswa Beasiswa Filter');
    }

    // =========================================================================
    // categoryLabel helper
    // =========================================================================

    public function test_category_label_returns_correct_string(): void
    {
        $s = $this->setUpSchool();

        $reguler   = Student::where('nis', $s['student']->nis)->first();
        $reguler->update(['category' => 'reguler']);
        $this->assertSame('Reguler', $reguler->fresh()->categoryLabel());

        $reguler->update(['category' => 'beasiswa']);
        $this->assertSame('Beasiswa', $reguler->fresh()->categoryLabel());
    }

    // =========================================================================
    // Existing students default category
    // =========================================================================

    public function test_existing_students_in_setup_have_reguler_category(): void
    {
        $s = $this->setUpSchool();

        // SchoolSetup tidak menetapkan category, jadi harus dapat default reguler
        // dari kolom DB (migration set default 'reguler').
        $this->assertSame('reguler', $s['student']->fresh()->category);
        $this->assertSame('reguler', $s['otherStudent']->fresh()->category);
    }
}

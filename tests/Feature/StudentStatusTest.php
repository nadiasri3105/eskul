<?php

namespace Tests\Feature;

use App\Livewire\Students\Index as StudentsIndex;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Butir Fase 1/3 — status siswa hanya aktif | tidak_aktif (PRD F03, F04, 3.7.23, 6.3.9).
 */
class StudentStatusTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    /**
     * Formulir siswa menerima 'tidak_aktif' dan menyimpannya ke database.
     */
    public function test_validation_accepts_tidak_aktif(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', '20260099')
            ->set('name', 'Coba Status')
            ->set('gender', 'L')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->set('status', 'tidak_aktif')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'nis' => '20260099',
            'status' => 'tidak_aktif',
        ]);
    }

    /**
     * Nilai lama 'nonaktif' dan 'lulus' ditolak validasi backend.
     */
    public function test_validation_rejects_legacy_values(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        foreach (['nonaktif', 'lulus'] as $legacy) {
            Livewire::test(StudentsIndex::class)
                ->set('nis', '20260098')
                ->set('name', 'Coba Status')
                ->set('gender', 'L')
                ->set('class_id', $s['class']->id)
                ->set('academic_year_id', $s['ay']->id)
                ->set('entry_year', 2026)
                ->set('status', $legacy)
                ->call('save')
                ->assertHasErrors(['status']);
        }

        $this->assertDatabaseMissing('students', ['status' => 'nonaktif']);
        $this->assertDatabaseMissing('students', ['status' => 'lulus']);
    }

    /**
     * scopeActive hanya mengembalikan siswa berstatus 'aktif'.
     */
    public function test_scope_active_returns_only_aktif_students(): void
    {
        $s = $this->setUpSchool();

        $s['otherStudent']->update(['status' => 'tidak_aktif']);

        $activeIds = Student::active()->pluck('id')->all();

        $this->assertSame([$s['student']->id], $activeIds);
    }
}

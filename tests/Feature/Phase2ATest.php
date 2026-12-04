<?php

namespace Tests\Feature;

use App\Livewire\Classes\Index as ClassesIndex;
use App\Livewire\Students\BendaharaIndex;
use App\Livewire\Students\Index as StudentsIndex;
use App\Livewire\Students\Promotion;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 2A — hapus hapus siswa/kelas, default kenaikan kelas XII,
 * kategori siswa di tampilan Bendahara.
 */
class Phase2ATest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // A. Tidak ada tombol / method hapus pada Data Kelas
    // =========================================================================

    public function test_classes_index_has_no_delete_button(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $response = $this->get(route('classes.index'));
        $response->assertOk();
        // Tidak ada teks yang terkait tombol hapus kelas.
        $response->assertDontSee('confirmDelete');
        $response->assertDontSee('modal-delete');
    }

    public function test_class_cannot_be_deleted_via_direct_livewire_call(): void
    {
        $s = $this->setUpSchool();
        $countBefore = SchoolClass::count();

        // Mount sebagai Admin, lalu coba panggil destroy — method tidak ada.
        $this->actingAs($s['admin']);
        $component = Livewire::test(ClassesIndex::class);

        // destroy() tidak terdefinisi; Livewire akan melempar error.
        $this->expectException(\Throwable::class);
        $component->call('destroy');

        // Pastikan jumlah kelas tidak berkurang.
        $this->assertSame($countBefore, SchoolClass::count());
    }

    public function test_classes_index_has_no_destroy_method(): void
    {
        $this->assertFalse(
            method_exists(\App\Livewire\Classes\Index::class, 'destroy'),
            'Classes\Index tidak boleh punya method destroy()'
        );
        $this->assertFalse(
            method_exists(\App\Livewire\Classes\Index::class, 'confirmDelete'),
            'Classes\Index tidak boleh punya method confirmDelete()'
        );
    }

    public function test_class_can_be_deactivated_via_edit(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(ClassesIndex::class)
            ->call('edit', $s['class']->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('classes', [
            'id' => $s['class']->id,
            'is_active' => false,
        ]);
    }

    // =========================================================================
    // A. Tidak ada method hapus pada Data Siswa
    // =========================================================================

    public function test_students_index_has_no_destroy_method(): void
    {
        $this->assertFalse(
            method_exists(\App\Livewire\Students\Index::class, 'destroy'),
            'Students\Index tidak boleh punya method destroy()'
        );
        $this->assertFalse(
            method_exists(\App\Livewire\Students\Index::class, 'confirmDelete'),
            'Students\Index tidak boleh punya method confirmDelete()'
        );
    }

    public function test_student_cannot_be_deleted_via_direct_livewire_call(): void
    {
        $s = $this->setUpSchool();
        $countBefore = Student::count();

        $this->actingAs($s['admin']);
        $component = Livewire::test(StudentsIndex::class);

        $this->expectException(\Throwable::class);
        $component->call('destroy');

        $this->assertSame($countBefore, Student::count());
    }

    public function test_student_can_be_deactivated_via_edit(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->call('edit', $s['student']->id)
            ->set('status', 'tidak_aktif')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'id'     => $s['student']->id,
            'status' => 'tidak_aktif',
        ]);
    }

    // =========================================================================
    // C. Default kenaikan kelas
    // =========================================================================

    public function test_promotion_defaults_to_tidak_melanjutkan_for_kelas_xii(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $kelasXII = SchoolClass::create([
            'name'             => 'XII IPA 1',
            'grade'            => 'XII',
            'academic_year_id' => $s['ay']->id,
            'is_active'        => true,
        ]);
        Student::create([
            'nis'              => 'XII001',
            'name'             => 'Siswa Dua Belas',
            'gender'           => 'L',
            'class_id'         => $kelasXII->id,
            'academic_year_id' => $s['ay']->id,
            'entry_year'       => 2024,
            'status'           => 'aktif',
        ]);

        $component = Livewire::test(Promotion::class)
            ->set('sourceClassId', $kelasXII->id)
            ->call('loadStudents');

        $rows = $component->get('rows');
        $this->assertNotEmpty($rows);

        foreach ($rows as $row) {
            $this->assertSame(
                'tidak_melanjutkan',
                $row['decision'],
                "Siswa kelas XII harus default 'tidak_melanjutkan', dapat '{$row['decision']}'"
            );
        }
    }

    public function test_promotion_defaults_to_naik_for_kelas_x(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        // $s['class'] adalah X IPA 1 dengan dua siswa aktif.
        $component = Livewire::test(Promotion::class)
            ->set('sourceClassId', $s['class']->id)
            ->call('loadStudents');

        $rows = $component->get('rows');
        $this->assertNotEmpty($rows);

        foreach ($rows as $row) {
            $this->assertSame(
                'naik',
                $row['decision'],
                "Siswa kelas X harus default 'naik', dapat '{$row['decision']}'"
            );
        }
    }

    public function test_promotion_defaults_to_naik_for_kelas_xi(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $kelasXI = SchoolClass::create([
            'name'             => 'XI IPA 1',
            'grade'            => 'XI',
            'academic_year_id' => $s['ay']->id,
            'is_active'        => true,
        ]);
        Student::create([
            'nis'              => 'XI001',
            'name'             => 'Siswa Sebelas',
            'gender'           => 'P',
            'class_id'         => $kelasXI->id,
            'academic_year_id' => $s['ay']->id,
            'entry_year'       => 2025,
            'status'           => 'aktif',
        ]);

        $component = Livewire::test(Promotion::class)
            ->set('sourceClassId', $kelasXI->id)
            ->call('loadStudents');

        $rows = $component->get('rows');
        $this->assertNotEmpty($rows);

        foreach ($rows as $row) {
            $this->assertSame('naik', $row['decision']);
        }
    }

    public function test_promotion_xii_default_has_null_target_class(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $kelasXII = SchoolClass::create([
            'name'             => 'XII IPS 1',
            'grade'            => 'XII',
            'academic_year_id' => $s['ay']->id,
            'is_active'        => true,
        ]);
        Student::create([
            'nis' => 'XII002', 'name' => 'Siswa XII B', 'gender' => 'L',
            'class_id' => $kelasXII->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2024, 'status' => 'aktif',
        ]);

        $component = Livewire::test(Promotion::class)
            ->set('sourceClassId', $kelasXII->id)
            ->call('loadStudents');

        foreach ($component->get('rows') as $row) {
            $this->assertNull($row['target_class_id'], 'Kelas XII yang tidak melanjutkan tidak perlu kelas tujuan');
        }
    }

    public function test_admin_can_override_xii_default_to_naik(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $kelasXII = SchoolClass::create([
            'name' => 'XII IPA 2', 'grade' => 'XII',
            'academic_year_id' => $s['ay']->id, 'is_active' => true,
        ]);
        $kelasX = $s['class']; // sudah ada dari setup

        Student::create([
            'nis' => 'XII003', 'name' => 'Siswa XII Override', 'gender' => 'L',
            'class_id' => $kelasXII->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2024, 'status' => 'aktif',
        ]);

        // Target naik: kembali ke kelas X (skenario khusus; yang penting Admin bisa override)
        $component = Livewire::test(Promotion::class)
            ->set('sourceClassId', $kelasXII->id)
            ->call('loadStudents')
            ->set('rows.0.decision', 'naik')
            ->set('rows.0.target_class_id', $kelasX->id)
            ->call('review')
            ->assertHasNoErrors()
            ->assertSet('step', 'confirm');

        // Admin berhasil mengubah default
        $rows = $component->get('rows');
        $this->assertSame('naik', $rows[0]['decision']);
    }

    // =========================================================================
    // D. Kategori siswa di tampilan Bendahara
    // =========================================================================

    public function test_bendahara_can_access_students_read_only_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('bendahara.students.index'))
            ->assertOk();
    }

    public function test_bendahara_students_page_shows_category_column(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        // Pastikan ada siswa beasiswa untuk diuji
        $s['student']->update(['category' => 'beasiswa']);

        Livewire::test(BendaharaIndex::class)
            ->assertSee($s['student']->name)
            ->assertSee('Beasiswa');
    }

    public function test_bendahara_students_page_shows_reguler_badge(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        // otherStudent defaultnya reguler
        Livewire::test(BendaharaIndex::class)
            ->assertSee($s['otherStudent']->name)
            ->assertSee('Reguler');
    }

    public function test_bendahara_students_page_has_no_edit_or_delete_method(): void
    {
        $this->assertFalse(
            method_exists(BendaharaIndex::class, 'save'),
            'BendaharaIndex tidak boleh punya method save()'
        );
        $this->assertFalse(
            method_exists(BendaharaIndex::class, 'destroy'),
            'BendaharaIndex tidak boleh punya method destroy()'
        );
        $this->assertFalse(
            method_exists(BendaharaIndex::class, 'create'),
            'BendaharaIndex tidak boleh punya method create()'
        );
        $this->assertFalse(
            method_exists(BendaharaIndex::class, 'edit'),
            'BendaharaIndex tidak boleh punya method edit()'
        );
    }

    public function test_bendahara_students_page_can_filter_by_category(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        $s['student']->update(['category' => 'beasiswa']);

        Livewire::test(BendaharaIndex::class)
            ->set('filterCategory', 'beasiswa')
            ->assertSee($s['student']->name)
            ->assertDontSee($s['otherStudent']->name);
    }

    public function test_admin_cannot_access_bendahara_students_route(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin'])
            ->get(route('bendahara.students.index'))
            ->assertStatus(403);
    }

    public function test_wali_cannot_access_bendahara_students_route(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('bendahara.students.index'))
            ->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Students\Index as StudentsIndex;
use App\Livewire\Students\Promotion;
use App\Livewire\Wali\Students as WaliStudents;
use App\Models\SchoolClass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Butir Fase 1/5 — data siswa dan pembaruan kelas (PRD F03):
 * penautan wali, kenaikan kelas massal, audit log, dan
 * pembatasan wali hanya melihat siswanya sendiri.
 */
class StudentPromotionTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    /**
     * Form siswa dapat menautkan wali saat menambah siswa baru,
     * dan wali terkait dapat melihat siswa tersebut.
     */
    public function test_new_student_can_be_linked_to_guardian_via_student_form(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', '20260010')
            ->set('name', 'Citra Lestari')
            ->set('gender', 'P')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->set('guardianIds', [(string) $s['guardian']->id])
            ->call('save')
            ->assertHasNoErrors();

        $student = \App\Models\Student::where('nis', '20260010')->firstOrFail();

        $this->assertDatabaseHas('guardian_student', [
            'guardian_id' => $s['guardian']->id,
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'link_student_guardian',
            'subject_id' => $student->id,
        ]);
    }

    /**
     * Form edit siswa dapat mengubah tautan wali.
     */
    public function test_edit_student_can_relink_guardian(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->call('edit', $s['student']->id)
            ->set('guardianIds', [(string) $s['otherGuardian']->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('guardian_student', [
            'guardian_id' => $s['otherGuardian']->id,
            'student_id' => $s['student']->id,
        ]);
        $this->assertDatabaseMissing('guardian_student', [
            'guardian_id' => $s['guardian']->id,
            'student_id' => $s['student']->id,
        ]);

        // Wali baru langsung melihat siswa yang ditautkan.
        $this->actingAs($s['otherWaliUser']);
        Livewire::test(WaliStudents::class)
            ->assertSee('Andi Saputra');
    }

    /**
     * Wali hanya melihat siswa yang ditautkan kepadanya.
     */
    public function test_wali_sees_only_own_students(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['waliUser']);
        Livewire::test(WaliStudents::class)
            ->assertSee('Andi Saputra')
            ->assertDontSee('Bunga Citra');

        $this->actingAs($s['otherWaliUser']);
        Livewire::test(WaliStudents::class)
            ->assertSee('Bunga Citra')
            ->assertDontSee('Andi Saputra');
    }

    /**
     * Kenaikan kelas massal: naik kelas, tinggal kelas, dan
     * tidak melanjutkan (status menjadi Tidak Aktif) dalam satu transaksi.
     */
    public function test_mass_promotion_updates_classes_and_status(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $target = SchoolClass::create([
            'name' => 'XI IPA 1', 'grade' => 'XI',
            'academic_year_id' => $s['ay']->id, 'is_active' => true,
        ]);

        $component = Livewire::test(Promotion::class)
            ->set('sourceClassId', $s['class']->id)
            ->call('loadStudents');

        $this->assertCount(2, $component->get('rows'));
        // Saran otomatis: "X IPA 1" -> "XI IPA 1".
        $rows = collect($component->get('rows'));
        $this->assertSame($target->id, (int) $rows->first()['target_class_id']);

        // Siswa pertama naik ke XI IPA 1; siswa kedua tidak melanjutkan.
        $component
            ->set('rows.0.decision', 'naik')
            ->set('rows.0.target_class_id', $target->id)
            ->set('rows.1.decision', 'tidak_melanjutkan')
            ->call('review')
            ->assertSet('step', 'confirm')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'id' => $s['student']->id,
            'class_id' => $target->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('students', [
            'id' => $s['otherStudent']->id,
            'class_id' => $s['class']->id,
            'status' => 'tidak_aktif',
        ]);

        // Audit tercatat: kelas lama, kelas baru, pelaku.
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'promote_student',
            'subject_id' => $s['student']->id,
            'user_id' => $s['admin']->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'promote_student',
            'subject_id' => $s['otherStudent']->id,
        ]);
        $this->assertStringContainsStringIgnoringCase('XI IPA 1', \App\Models\ActivityLog::query()
            ->where('subject_id', $s['student']->id)->value('description'));
    }

    /**
     * Siswa yang "tinggal kelas" tidak berpindah kelas, tetap tercatat audit.
     */
    public function test_mass_promotion_repeat_grade_keeps_class(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(Promotion::class)
            ->set('sourceClassId', $s['class']->id)
            ->call('loadStudents')
            ->set('rows.0.decision', 'tinggal')
            ->set('rows.1.decision', 'tidak_melanjutkan')
            ->call('review')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'id' => $s['student']->id,
            'class_id' => $s['class']->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'promote_student',
            'subject_id' => $s['student']->id,
        ]);
    }

    /**
     * Kelas tujuan wajib untuk siswa yang naik; wajib saat review.
     */
    public function test_promotion_requires_target_class_for_naik(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(Promotion::class)
            ->set('sourceClassId', $s['class']->id)
            ->call('loadStudents')
            ->set('rows.0.decision', 'naik')
            ->set('rows.0.target_class_id', null)
            ->set('rows.1.decision', 'tinggal')
            ->call('review')
            ->assertHasErrors(['rows.0.target_class_id'])
            ->assertSet('step', 'review');
    }

    /**
     * Mengubah kelas lewat form edit siswa tercatat di audit log
     * beserta kelas lama dan kelas baru.
     */
    public function test_class_change_via_edit_form_is_audited(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $newClass = SchoolClass::create([
            'name' => 'X IPS 1', 'grade' => 'X',
            'academic_year_id' => $s['ay']->id, 'is_active' => true,
        ]);

        Livewire::test(StudentsIndex::class)
            ->call('edit', $s['student']->id)
            ->set('class_id', $newClass->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('students', [
            'id' => $s['student']->id,
            'class_id' => $newClass->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'update_student_class',
            'subject_id' => $s['student']->id,
            'user_id' => $s['admin']->id,
        ]);
        $description = \App\Models\ActivityLog::query()
            ->where('activity', 'update_student_class')
            ->where('subject_id', $s['student']->id)
            ->value('description');
        $this->assertStringContainsStringIgnoringCase('X IPA 1', $description);
        $this->assertStringContainsStringIgnoringCase('X IPS 1', $description);
    }

    /**
     * NIS harus unik — validasi backend menolak duplikat.
     */
    public function test_nis_must_be_unique(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        Livewire::test(StudentsIndex::class)
            ->set('nis', $s['student']->nis)
            ->set('name', 'Duplikat NIS')
            ->set('gender', 'L')
            ->set('class_id', $s['class']->id)
            ->set('academic_year_id', $s['ay']->id)
            ->set('entry_year', 2026)
            ->call('save')
            ->assertHasErrors(['nis']);

        $this->assertDatabaseMissing('students', ['name' => 'Duplikat NIS']);
    }

    /**
     * Daftar siswa dapat difilter berdasarkan kelas, angkatan, dan status.
     */
    public function test_student_list_filters(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $olderClass = SchoolClass::create([
            'name' => 'X IPA 2', 'grade' => 'X',
            'academic_year_id' => $s['ay']->id, 'is_active' => true,
        ]);
        \App\Models\Student::create([
            'nis' => '20250001', 'name' => 'Rina Tahun Lalu', 'gender' => 'P',
            'class_id' => $olderClass->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2025, 'status' => 'tidak_aktif',
        ]);

        // Filter angkatan.
        Livewire::test(StudentsIndex::class)
            ->set('filterEntryYear', '2025')
            ->assertSee('Rina Tahun Lalu')
            ->assertDontSee('Andi Saputra');

        // Filter kelas.
        Livewire::test(StudentsIndex::class)
            ->set('filterClass', $olderClass->id)
            ->assertSee('Rina Tahun Lalu')
            ->assertDontSee('Andi Saputra');

        // Filter status.
        Livewire::test(StudentsIndex::class)
            ->set('filterStatus', 'aktif')
            ->assertSee('Andi Saputra')
            ->assertDontSee('Rina Tahun Lalu');
    }

    /**
     * Halaman kenaikan kelas hanya untuk Admin; bendahara, wali, dan
     * kepala sekolah ditolak.
     */
    public function test_promotion_page_is_restricted_to_admin(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['bendahara'])
            ->get(route('students.promotion'))
            ->assertStatus(403);

        $this->actingAs($s['waliUser'])
            ->get(route('students.promotion'))
            ->assertStatus(403);

        $this->actingAs($s['kepala'])
            ->get(route('students.promotion'))
            ->assertStatus(403);

        $this->actingAs($s['admin'])
            ->get(route('students.promotion'))
            ->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Guardians\Import as GuardianImport;
use App\Livewire\Students\Import as StudentImport;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Services\GuardianImportService;
use App\Services\StudentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 2B — impor siswa dan wali.
 */
class Phase2BImportTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // Helper: buat file xlsx sementara
    // =========================================================================

    /**
     * Buat UploadedFile xlsx dari baris data.
     *
     * @param  array<int, array>  $rows  Termasuk baris header di index 0.
     */
    private function makeXlsx(array $rows, string $name = 'test.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $colIndex => $value) {
                $sheet->setCellValueByColumnAndRow($colIndex + 1, $rowIndex + 1, $value);
            }
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'test_'.uniqid().'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    // =========================================================================
    // A. Impor Siswa — routes dan authorization
    // =========================================================================

    public function test_admin_can_access_student_import_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin'])
            ->get(route('students.import'))
            ->assertOk();
    }

    public function test_bendahara_cannot_access_student_import_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('students.import'))
            ->assertStatus(403);
    }

    public function test_wali_cannot_access_student_import_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('students.import'))
            ->assertStatus(403);
    }

    // =========================================================================
    // B. Impor Siswa — service langsung
    // =========================================================================

    public function test_student_import_valid_rows_are_imported(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['NIS', 'Nama', 'Kelas', 'Tahun Masuk', 'Kategori'],
            ['IMP001', 'Siswa Impor Satu', $s['class']->name, 2026, 'reguler'],
            ['IMP002', 'Siswa Impor Dua', $s['class']->name, 2026, 'beasiswa'],
        ]);

        $result = app(StudentImportService::class)->import($file, $s['admin']);

        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['skipped']);
        $this->assertEmpty(array_filter($result['errors'], fn ($e) => ! str_contains($e['reason'], 'dilewati')));

        $this->assertDatabaseHas('students', ['nis' => 'IMP001', 'name' => 'Siswa Impor Satu', 'category' => 'reguler']);
        $this->assertDatabaseHas('students', ['nis' => 'IMP002', 'name' => 'Siswa Impor Dua',  'category' => 'beasiswa']);
    }

    public function test_student_import_duplicate_nis_is_skipped(): void
    {
        $s = $this->setUpSchool();

        // $s['student']->nis = '20260001'
        $file = $this->makeXlsx([
            ['NIS', 'Nama', 'Kelas', 'Tahun Masuk', 'Kategori'],
            [$s['student']->nis, 'Duplikat', $s['class']->name, 2026, 'reguler'],
            ['IMP999', 'Siswa Baru',   $s['class']->name, 2026, 'reguler'],
        ]);

        $result = app(StudentImportService::class)->import($file, $s['admin']);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['skipped']);

        // Baris duplikat dilaporkan di errors dengan kata "dilewati".
        $dupError = collect($result['errors'])->first(fn ($e) => str_contains($e['reason'], 'dilewati'));
        $this->assertNotNull($dupError);

        $this->assertDatabaseHas('students', ['nis' => 'IMP999']);
        // Pastikan nama siswa original tidak berubah.
        $this->assertDatabaseHas('students', ['nis' => $s['student']->nis, 'name' => $s['student']->name]);
    }

    public function test_student_import_invalid_rows_are_reported_not_imported(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['NIS', 'Nama', 'Kelas', 'Tahun Masuk', 'Kategori'],
            ['', 'Tanpa NIS',       $s['class']->name, 2026,   'reguler'],  // NIS kosong
            ['X001', '',            $s['class']->name, 2026,   'reguler'],  // Nama kosong
            ['X002', 'Kelas Salah', 'KELAS TIDAK ADA', 2026,   'reguler'],  // Kelas tidak ada
            ['X003', 'Tahun Salah', $s['class']->name, 'bukan', 'reguler'], // Tahun bukan angka
            ['X004', 'Kat Salah',   $s['class']->name, 2026,   'invalid'],  // Kategori salah
        ]);

        $result = app(StudentImportService::class)->import($file, $s['admin']);

        $this->assertSame(0, $result['imported']);
        $this->assertCount(5, $result['errors']);

        // Tidak ada satupun yang masuk ke DB.
        $this->assertDatabaseMissing('students', ['nis' => 'X001']);
        $this->assertDatabaseMissing('students', ['nis' => 'X002']);
        $this->assertDatabaseMissing('students', ['nis' => 'X003']);
        $this->assertDatabaseMissing('students', ['nis' => 'X004']);
    }

    public function test_student_import_empty_category_defaults_to_reguler(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['NIS', 'Nama', 'Kelas', 'Tahun Masuk', 'Kategori'],
            ['DEF001', 'Siswa Default Cat', $s['class']->name, 2026, ''],
        ]);

        $result = app(StudentImportService::class)->import($file, $s['admin']);

        $this->assertSame(1, $result['imported']);
        $this->assertDatabaseHas('students', ['nis' => 'DEF001', 'category' => 'reguler']);
    }

    public function test_student_import_records_audit_log(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['NIS', 'Nama', 'Kelas', 'Tahun Masuk', 'Kategori'],
            ['AUD001', 'Siswa Audit', $s['class']->name, 2026, 'reguler'],
        ]);

        app(StudentImportService::class)->import($file, $s['admin']);

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'import_students',
            'user_id'  => $s['admin']->id,
        ]);
    }

    // =========================================================================
    // C. Impor Siswa — validasi file di Livewire component
    // =========================================================================

    public function test_student_import_rejects_non_xlsx_file(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $csvFile = UploadedFile::fake()->create('data.csv', 10, 'text/csv');

        Livewire::test(StudentImport::class)
            ->set('file', $csvFile)
            ->call('import')
            ->assertHasErrors(['file']);
    }

    public function test_student_import_rejects_oversized_file(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        // 2049 KB > 2048 KB limit
        $bigFile = UploadedFile::fake()->create('big.xlsx', 2049,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        Livewire::test(StudentImport::class)
            ->set('file', $bigFile)
            ->call('import')
            ->assertHasErrors(['file']);
    }

    public function test_bendahara_cannot_call_student_import_action(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['admin']);
        $component = Livewire::test(StudentImport::class);

        $this->actingAs($s['bendahara']);
        $component->call('import')->assertStatus(403);
    }

    // =========================================================================
    // D. Impor Wali — service langsung
    // =========================================================================

    public function test_guardian_import_valid_rows_are_imported(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['Nama', 'No. Telepon', 'Email', 'NIS Siswa'],
            ['Wali Impor Satu', '08100000001', 'waliimpor1@test.com', ''],
            ['Wali Impor Dua',  '08100000002', 'waliimpor2@test.com', $s['student']->nis],
        ]);

        $result = app(GuardianImportService::class)->import($file, $s['admin']);

        $this->assertSame(2, $result['imported']);
        $this->assertSame(0, $result['skipped']);

        $this->assertDatabaseHas('users', ['email' => 'waliimpor1@test.com', 'role' => 'wali']);
        $this->assertDatabaseHas('users', ['email' => 'waliimpor2@test.com']);

        // Wali kedua harus terhubung ke siswa.
        $user2    = User::where('email', 'waliimpor2@test.com')->first();
        $guardian2 = Guardian::where('user_id', $user2->id)->first();
        $this->assertDatabaseHas('guardian_student', [
            'guardian_id' => $guardian2->id,
            'student_id'  => $s['student']->id,
        ]);
    }

    public function test_guardian_import_duplicate_email_is_skipped(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['Nama', 'No. Telepon', 'Email', 'NIS Siswa'],
            ['Wali Duplikat Email', '08100099999', $s['waliUser']->email, ''],
            ['Wali Baru',          '08100088888', 'walinewx@test.com',   ''],
        ]);

        $result = app(GuardianImportService::class)->import($file, $s['admin']);

        $this->assertSame(1, $result['imported']);
        $this->assertSame(1, $result['skipped']);

        $dupError = collect($result['errors'])->first(fn ($e) => str_contains($e['reason'], 'dilewati'));
        $this->assertNotNull($dupError);
    }

    public function test_guardian_import_duplicate_phone_is_skipped(): void
    {
        $s = $this->setUpSchool();

        // $s['guardian']->phone = '0811'
        $file = $this->makeXlsx([
            ['Nama', 'No. Telepon', 'Email', 'NIS Siswa'],
            ['Duplikat Telepon', $s['guardian']->phone, 'unik@test.com', ''],
        ]);

        $result = app(GuardianImportService::class)->import($file, $s['admin']);

        $this->assertSame(0, $result['imported']);
        $this->assertSame(1, $result['skipped']);
    }

    public function test_guardian_import_invalid_rows_are_reported(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['Nama', 'No. Telepon', 'Email', 'NIS Siswa'],
            ['', '08100000099', 'ok@test.com', ''],           // nama kosong
            ['Tanpa Telp', '', 'ok2@test.com', ''],           // telepon kosong
            ['Email Salah', '08100000098', 'bukan-email', ''],// email tidak valid
            ['NIS Salah',   '08100000097', 'nis@test.com', 'TIDAKADA'], // NIS tidak ada
        ]);

        $result = app(GuardianImportService::class)->import($file, $s['admin']);

        $this->assertSame(0, $result['imported']);
        $this->assertCount(4, $result['errors']);
    }

    public function test_guardian_import_records_audit_log(): void
    {
        $s = $this->setUpSchool();

        $file = $this->makeXlsx([
            ['Nama', 'No. Telepon', 'Email', 'NIS Siswa'],
            ['Wali Audit', '08100000050', 'wali.audit@test.com', ''],
        ]);

        app(GuardianImportService::class)->import($file, $s['admin']);

        $this->assertDatabaseHas('activity_logs', [
            'activity' => 'import_guardians',
            'user_id'  => $s['admin']->id,
        ]);
    }

    // =========================================================================
    // E. Impor Wali — validasi file di Livewire component
    // =========================================================================

    public function test_guardian_import_rejects_non_xlsx_file(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin']);

        $csvFile = UploadedFile::fake()->create('wali.csv', 10, 'text/csv');

        Livewire::test(GuardianImport::class)
            ->set('file', $csvFile)
            ->call('import')
            ->assertHasErrors(['file']);
    }

    public function test_bendahara_cannot_call_guardian_import_action(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['admin']);
        $component = Livewire::test(GuardianImport::class);

        $this->actingAs($s['bendahara']);
        $component->call('import')->assertStatus(403);
    }

    public function test_admin_can_access_guardian_import_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['admin'])
            ->get(route('guardians.import'))
            ->assertOk();
    }

    public function test_bendahara_cannot_access_guardian_import_page(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara'])
            ->get(route('guardians.import'))
            ->assertStatus(403);
    }

    // =========================================================================
    // F. Download template
    // =========================================================================

    public function test_student_import_template_can_be_built(): void
    {
        $path = app(StudentImportService::class)->buildTemplate();
        $this->assertFileExists($path);
        $this->assertStringEndsWith('.xlsx', $path);
        @unlink($path);
    }

    public function test_guardian_import_template_can_be_built(): void
    {
        $path = app(GuardianImportService::class)->buildTemplate();
        $this->assertFileExists($path);
        $this->assertStringEndsWith('.xlsx', $path);
        @unlink($path);
    }
}

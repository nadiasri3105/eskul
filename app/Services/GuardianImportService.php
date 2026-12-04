<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Fase 2B (PRD v1.4 F03) — impor data wali dari file Excel.
 *
 * Kolom template (baris 1 adalah header):
 *   A: Nama | B: No. Telepon | C: Email | D: NIS Siswa (opsional)
 *
 * Aturan:
 * - Nama dan No. Telepon wajib.
 * - Email harus format valid; jika sudah ada di users → skip + laporan.
 * - No. Telepon yang sudah ada di guardians → skip + laporan.
 * - Impor tidak membuat akun login (password random, tidak disebarkan).
 * - Jika NIS Siswa diisi, wali ditautkan ke siswa tersebut.
 * - Baris kosong sepenuhnya dilewati tanpa error.
 */
class GuardianImportService
{
    /**
     * @return array{
     *   imported: int,
     *   skipped:  int,
     *   errors:   list<array{row: int, data: array, reason: string}>
     * }
     */
    public function import(UploadedFile $file, User $actor): array
    {
        /** @var array<int, array<int, mixed>> $rows */
        $rows = Excel::toArray(new \stdClass(), $file)[0] ?? [];

        $imported = 0;
        $skipped  = 0;
        $errors   = [];

        foreach ($rows as $index => $row) {
            $rowNum = $index + 1;

            if ($index === 0) {
                continue; // header
            }

            $row   = array_pad(array_values((array) $row), 4, null);
            $nama  = trim((string) ($row[0] ?? ''));
            $telp  = trim((string) ($row[1] ?? ''));
            $email = trim((string) ($row[2] ?? ''));
            $nis   = trim((string) ($row[3] ?? ''));

            // Baris benar-benar kosong.
            if ($nama === '' && $telp === '' && $email === '') {
                continue;
            }

            $rowData = [
                'Nama'       => $nama,
                'No. Telepon'=> $telp,
                'Email'      => $email,
                'NIS Siswa'  => $nis,
            ];

            // ---- Validasi ----

            if ($nama === '') {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'Nama tidak boleh kosong.'];
                continue;
            }

            if (mb_strlen($nama) > 120) {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'Nama terlalu panjang (maks 120 karakter).'];
                continue;
            }

            if ($telp === '') {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'No. Telepon tidak boleh kosong.'];
                continue;
            }

            if (mb_strlen($telp) > 30) {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'No. Telepon terlalu panjang (maks 30 karakter).'];
                continue;
            }

            // Email opsional tapi jika diisi harus valid.
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'Format email tidak valid.'];
                continue;
            }

            // Email duplikat di users → skip.
            if ($email !== '' && User::where('email', $email)->exists()) {
                $skipped++;
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => "Email {$email} sudah terdaftar (dilewati)."];
                continue;
            }

            // No. Telepon duplikat di guardians → skip.
            if (Guardian::where('phone', $telp)->exists()) {
                $skipped++;
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => "No. Telepon {$telp} sudah terdaftar (dilewati)."];
                continue;
            }

            // NIS siswa (opsional): jika diisi harus valid & aktif.
            $studentId = null;
            if ($nis !== '') {
                $student = Student::where('nis', $nis)->where('status', 'aktif')->first();
                if ($student === null) {
                    $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => "NIS siswa \"{$nis}\" tidak ditemukan atau tidak aktif."];
                    continue;
                }
                $studentId = $student->id;
            }

            // ---- Simpan ----
            // Buat akun user (tanpa email jika tidak diisi, gunakan placeholder unik).
            $userEmail = $email !== '' ? $email : 'wali_'.Str::random(8).'@import.local';
            $user = User::create([
                'name'     => $nama,
                'email'    => $userEmail,
                'password' => Hash::make(Str::random(24)),
                'role'     => Role::Wali->value,
            ]);

            $guardian = Guardian::create([
                'user_id' => $user->id,
                'phone'   => $telp,
            ]);

            if ($studentId !== null) {
                $guardian->students()->attach($studentId, ['relationship' => 'orang_tua']);
            }

            $imported++;
        }

        AuditLogger::log(
            'import_guardians',
            null,
            "Impor wali: {$imported} berhasil, {$skipped} dilewati (duplikat), "
                .count($errors).' baris bermasalah.',
            $actor,
        );

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /** Buat template xlsx, kembalikan path sementara. */
    public function buildTemplate(): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Impor Wali');

        $headers = ['Nama', 'No. Telepon', 'Email', 'NIS Siswa (opsional)'];
        foreach ($headers as $col => $header) {
            $sheet->setCellValueByColumnAndRow($col + 1, 1, $header);
        }
        $sheet->fromArray(['Nama Orang Tua', '08123456789', 'ortu@email.com', '20260001'], null, 'A2');

        foreach (range(1, 4) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'template_impor_wali_'.uniqid().'.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);

        return $path;
    }
}

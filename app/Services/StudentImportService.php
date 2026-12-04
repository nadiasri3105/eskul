<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Fase 2B (PRD v1.4 F03) — impor data siswa dari file Excel.
 *
 * Kolom template (baris 1 adalah header, diabaikan saat impor):
 *   A: NIS | B: Nama | C: Kelas (nama) | D: Tahun Masuk | E: Kategori
 *
 * Aturan:
 * - NIS wajib & unik; jika sudah ada → skip + laporkan duplikat.
 * - Nama wajib (maks 120 karakter).
 * - Kelas harus ada di tabel classes (case-insensitive).
 * - Tahun Masuk harus integer 2000–2100.
 * - Kategori: reguler/beasiswa (kosong = reguler).
 * - Baris kosong sepenuhnya dilewati tanpa error.
 * - File tidak disimpan permanen setelah impor selesai.
 */
class StudentImportService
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
        // toArray() membaca semua sheet; ambil sheet pertama.
        /** @var array<int, array<int, mixed>> $rows */
        $rows = Excel::toArray(new \stdClass(), $file)[0] ?? [];

        $imported = 0;
        $skipped  = 0;
        $errors   = [];

        // Cache kelas agar tidak query berulang.
        /** @var array<string, int> $classMap  nama_lowercase => id */
        $classMap = SchoolClass::all()
            ->mapWithKeys(fn ($c) => [mb_strtolower(trim((string) $c->name)) => $c->id])
            ->all();

        foreach ($rows as $index => $row) {
            $rowNum = $index + 1; // nomor baris untuk laporan (1-based)

            // Baris pertama adalah header — lewati.
            if ($index === 0) {
                continue;
            }

            // Normalise: pastikan kolom cukup.
            $row = array_pad(array_values((array) $row), 5, null);

            $nis       = trim((string) ($row[0] ?? ''));
            $nama      = trim((string) ($row[1] ?? ''));
            $kelas     = trim((string) ($row[2] ?? ''));
            $tahunRaw  = $row[3] ?? null;
            $kategori  = mb_strtolower(trim((string) ($row[4] ?? '')));

            // Baris benar-benar kosong → lewati tanpa laporan.
            if ($nis === '' && $nama === '' && $kelas === '') {
                continue;
            }

            $rowData = [
                'NIS'         => $nis,
                'Nama'        => $nama,
                'Kelas'       => $kelas,
                'Tahun Masuk' => $tahunRaw,
                'Kategori'    => $kategori ?: 'reguler',
            ];

            // ---- Validasi ----

            if ($nis === '') {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'NIS tidak boleh kosong.'];
                continue;
            }

            if ($nama === '') {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'Nama tidak boleh kosong.'];
                continue;
            }

            if (mb_strlen($nama) > 120) {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'Nama terlalu panjang (maks 120 karakter).'];
                continue;
            }

            // NIS duplikat → skip (bukan error, tapi dilaporkan terpisah).
            if (Student::where('nis', $nis)->exists()) {
                $skipped++;
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => "NIS {$nis} sudah ada (dilewati)."];
                continue;
            }

            // Kelas wajib ada.
            if ($kelas === '') {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'Kolom Kelas tidak boleh kosong.'];
                continue;
            }

            $classId = $classMap[mb_strtolower($kelas)] ?? null;
            if ($classId === null) {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => "Kelas \"{$kelas}\" tidak ditemukan."];
                continue;
            }

            // Tahun Masuk harus integer 2000–2100.
            $tahun = is_numeric($tahunRaw) ? (int) $tahunRaw : null;
            if ($tahun === null || $tahun < 2000 || $tahun > 2100) {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => 'Tahun Masuk harus angka antara 2000 dan 2100.'];
                continue;
            }

            // Kategori.
            if ($kategori === '') {
                $kategori = 'reguler';
            } elseif (! in_array($kategori, ['reguler', 'beasiswa'], true)) {
                $errors[] = ['row' => $rowNum, 'data' => $rowData, 'reason' => "Kategori \"{$kategori}\" tidak valid (gunakan reguler atau beasiswa)."];
                continue;
            }

            // ---- Simpan ----
            Student::create([
                'nis'        => $nis,
                'name'       => $nama,
                'gender'     => 'L',  // tidak ada di template, default L
                'class_id'   => $classId,
                'entry_year' => $tahun,
                'category'   => $kategori,
                'status'     => 'aktif',
            ]);

            $imported++;
        }

        AuditLogger::log(
            'import_students',
            null,
            "Impor siswa: {$imported} berhasil, {$skipped} dilewati (NIS duplikat), "
                .count($errors).' baris bermasalah.',
            $actor,
        );

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * Buat file template xlsx dan kembalikan path sementaranya.
     * Caller bertanggung jawab menghapus file setelah dikirim.
     */
    public function buildTemplate(): string
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Impor Siswa');

        $headers = ['NIS', 'Nama', 'Kelas', 'Tahun Masuk', 'Kategori (reguler/beasiswa)'];
        foreach ($headers as $col => $header) {
            $sheet->setCellValueByColumnAndRow($col + 1, 1, $header);
        }

        // Contoh baris.
        $sheet->fromArray(['20260001', 'Nama Siswa', 'X IPA 1', 2026, 'reguler'], null, 'A2');

        // Auto-width kolom.
        foreach (range(1, 5) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'template_impor_siswa_'.uniqid().'.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);

        return $path;
    }
}

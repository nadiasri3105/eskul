<?php

namespace App\Livewire\Students;

use App\Livewire\Concerns\RequiresAdmin;
use App\Services\StudentImportService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Fase 2B (PRD v1.4 F03) — impor data siswa (halaman Admin).
 */
#[Layout('layouts.app', ['title' => 'Impor Siswa'])]
class Import extends Component
{
    use RequiresAdmin, WithFileUploads;

    /** File yang diunggah (Livewire temporary upload). */
    public $file = null;

    /**
     * Baris pratinjau (maks 5 baris data setelah header).
     * @var list<array{row: int, nis: string, nama: string, kelas: string, tahun: mixed, kategori: string}>
     */
    public array $preview = [];

    /** Pesan error saat membaca file pratinjau. */
    public string $previewError = '';

    /**
     * Hasil impor setelah konfirmasi.
     * @var array{imported: int, skipped: int, errors: list<array{row: int, data: array, reason: string}>}|null
     */
    public ?array $result = null;

    /** Apakah ada file yang siap diimpor (pratinjau berhasil). */
    public bool $readyToImport = false;

    /**
     * Dipanggil otomatis saat Livewire mendeteksi perubahan pada $file.
     * Parse 5 baris pertama untuk pratinjau.
     */
    public function updatedFile(): void
    {
        $this->preview      = [];
        $this->previewError = '';
        $this->result       = null;
        $this->readyToImport = false;

        if ($this->file === null) {
            return;
        }

        // Validasi cepat sebelum pratinjau.
        $this->validateOnly('file', [
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048'],
        ], [
            'file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'file.max'   => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            $rows = Excel::toArray(new \stdClass(), $this->file->getRealPath())[0] ?? [];
            // Ambil maks 5 baris data (lewati baris 0 = header).
            $dataRows = array_slice($rows, 1, 5);

            foreach ($dataRows as $i => $row) {
                $row = array_pad(array_values((array) $row), 5, null);
                $this->preview[] = [
                    'row'      => $i + 2, // nomor baris (header = 1)
                    'nis'      => trim((string) ($row[0] ?? '')),
                    'nama'     => trim((string) ($row[1] ?? '')),
                    'kelas'    => trim((string) ($row[2] ?? '')),
                    'tahun'    => $row[3],
                    'kategori' => mb_strtolower(trim((string) ($row[4] ?? ''))) ?: 'reguler',
                ];
            }

            $this->readyToImport = true;
        } catch (\Throwable $e) {
            $this->previewError = 'Gagal membaca file: '.$e->getMessage();
        }
    }

    /** Unduh template xlsx. */
    public function downloadTemplate(StudentImportService $service): BinaryFileResponse
    {
        $path = $service->buildTemplate();

        return response()->download($path, 'template_impor_siswa.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** Konfirmasi dan jalankan impor. */
    public function import(StudentImportService $service): void
    {
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048'],
        ], [
            'file.required' => 'Pilih file terlebih dahulu.',
            'file.mimes'    => 'File harus berformat .xlsx atau .xls.',
            'file.max'      => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            // Konversi Livewire TemporaryUploadedFile ke UploadedFile standar.
            $uploadedFile = $this->file;
            $this->result = $service->import($uploadedFile, auth()->user());

            $msg = "Impor selesai: {$this->result['imported']} berhasil, "
                ."{$this->result['skipped']} dilewati.";

            if (count($this->result['errors']) > 0) {
                $msg .= ' '.count($this->result['errors']).' baris bermasalah (lihat tabel di bawah).';
            }

            $this->dispatch('notify', type: 'success', message: $msg);
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: 'Impor gagal: '.$e->getMessage());
        }

        // Bersihkan file temporary.
        $this->file          = null;
        $this->preview       = [];
        $this->readyToImport = false;
    }

    public function render()
    {
        return view('livewire.students.import');
    }
}

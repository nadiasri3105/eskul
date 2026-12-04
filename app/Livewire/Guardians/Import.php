<?php

namespace App\Livewire\Guardians;

use App\Livewire\Concerns\RequiresAdmin;
use App\Services\GuardianImportService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Fase 2B (PRD v1.4 F03) — impor data wali (halaman Admin).
 */
#[Layout('layouts.app', ['title' => 'Impor Wali'])]
class Import extends Component
{
    use RequiresAdmin, WithFileUploads;

    public $file = null;

    /** @var list<array{row: int, nama: string, telp: string, email: string, nis: string}> */
    public array $preview = [];

    public string $previewError = '';

    /** @var array{imported: int, skipped: int, errors: list<array>}|null */
    public ?array $result = null;

    public bool $readyToImport = false;

    public function updatedFile(): void
    {
        $this->preview       = [];
        $this->previewError  = '';
        $this->result        = null;
        $this->readyToImport = false;

        if ($this->file === null) {
            return;
        }

        $this->validateOnly('file', [
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048'],
        ], [
            'file.mimes' => 'File harus berformat .xlsx atau .xls.',
            'file.max'   => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            $rows     = Excel::toArray(new \stdClass(), $this->file->getRealPath())[0] ?? [];
            $dataRows = array_slice($rows, 1, 5);

            foreach ($dataRows as $i => $row) {
                $row = array_pad(array_values((array) $row), 4, null);
                $this->preview[] = [
                    'row'   => $i + 2,
                    'nama'  => trim((string) ($row[0] ?? '')),
                    'telp'  => trim((string) ($row[1] ?? '')),
                    'email' => trim((string) ($row[2] ?? '')),
                    'nis'   => trim((string) ($row[3] ?? '')),
                ];
            }

            $this->readyToImport = true;
        } catch (\Throwable $e) {
            $this->previewError = 'Gagal membaca file: '.$e->getMessage();
        }
    }

    public function downloadTemplate(GuardianImportService $service): BinaryFileResponse
    {
        $path = $service->buildTemplate();

        return response()->download($path, 'template_impor_wali.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function import(GuardianImportService $service): void
    {
        $this->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048'],
        ], [
            'file.required' => 'Pilih file terlebih dahulu.',
            'file.mimes'    => 'File harus berformat .xlsx atau .xls.',
            'file.max'      => 'Ukuran file maksimal 2 MB.',
        ]);

        try {
            $this->result = $service->import($this->file, auth()->user());

            $msg = "Impor selesai: {$this->result['imported']} berhasil, "
                ."{$this->result['skipped']} dilewati.";

            if (count($this->result['errors']) > 0) {
                $msg .= ' '.count($this->result['errors']).' baris bermasalah.';
            }

            $this->dispatch('notify', type: 'success', message: $msg);
        } catch (\Throwable $e) {
            $this->dispatch('notify', type: 'error', message: 'Impor gagal: '.$e->getMessage());
        }

        $this->file          = null;
        $this->preview       = [];
        $this->readyToImport = false;
    }

    public function render()
    {
        return view('livewire.guardians.import');
    }
}

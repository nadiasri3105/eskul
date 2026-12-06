<?php

namespace App\Exports;

use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Fase 4A (PRD v1.4 F11) — Ekspor Laporan Tagihan ke Excel (.xlsx).
 * Filter hanya Tahun Ajaran dan Bulan; filter kelas, jenis, status dihapus.
 */
class InvoiceExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    public function __construct(
        private readonly ?int $academicYearId,
        private readonly string $month,   // format 'YYYY-MM' atau ''
    ) {}

    public function headings(): array
    {
        return [
            'No. Tagihan',
            'Siswa',
            'NIS',
            'Kelas',
            'Jenis',
            'Periode',
            'Nominal (Rp)',
            'Terbayar (Rp)',
            'Sisa (Rp)',
            'Jatuh Tempo',
            'Status',
        ];
    }

    public function collection(): Collection
    {
        return Invoice::query()
            ->with(['student.class', 'paymentType', 'academicYear'])
            ->when($this->academicYearId, fn ($q) => $q->where('academic_year_id', $this->academicYearId))
            ->when($this->month !== '', function ($q) {
                $q->whereYear('due_date', substr($this->month, 0, 4))
                  ->whereMonth('due_date', substr($this->month, 5, 2));
            })
            ->latest()
            ->get()
            ->map(fn (Invoice $i) => [
                $i->invoice_number,
                $i->student->name,
                $i->student->nis,
                $i->student->class?->name ?? '—',
                $i->paymentType->name,
                $i->period,
                (float) $i->amount,
                (float) $i->paid_amount,
                (float) $i->remaining_amount,
                $i->due_date->format('Y-m-d'),
                $i->status,
            ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FFB5121B']],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }
}

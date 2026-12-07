<?php

namespace App\Http\Controllers;

use App\Models\JournalEntry;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * PRD v1.5 F10 — ekspor Jurnal Umum ke PDF dan Excel.
 * Layout: kolom Tgl, Perkiraan, Ref., Debet, Kredit.
 * Debit rata kiri, kredit menjorok; Tgl hanya di baris pertama tiap jurnal.
 * Baris Jumlah di bagian bawah (debit = kredit).
 * Hanya transaksi berstatus Diposting.
 * Setiap ekspor dicatat ke audit trail (F14).
 */
class JournalExportController extends Controller
{
    public function pdf(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && $user->isBendahara(), 403, 'Akses ditolak.');

        [$entries, $grandDebit, $grandCredit, $periodLabel] = $this->fetchEntries($request);

        AuditLogger::log('export_journal', null, 'Mengunduh Jurnal Umum PDF periode '.$periodLabel);

        $pdf = Pdf::loadView('pdf.journal', [
            'entries'      => $entries,
            'grandDebit'   => $grandDebit,
            'grandCredit'  => $grandCredit,
            'periodLabel'  => $periodLabel,
            'generatedAt'  => now(),
            'generatedBy'  => $user->name,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('jurnal-umum-'.now()->format('Ymd').'.pdf');
    }

    public function excel(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && $user->isBendahara(), 403, 'Akses ditolak.');

        [$entries, $grandDebit, $grandCredit, $periodLabel] = $this->fetchEntries($request);

        AuditLogger::log('export_journal', null, 'Mengunduh Jurnal Umum Excel periode '.$periodLabel);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jurnal Umum');

        // ---- Header kop ----
        $sheet->setCellValue('A1', 'SMA Pasundan 4 Bandung');
        $sheet->setCellValue('A2', 'JURNAL UMUM');
        $sheet->setCellValue('A3', 'Periode: '.$periodLabel);
        $sheet->setCellValue('A4', 'Dicetak: '.now()->format('d/m/Y H:i').' oleh '.$user->name);

        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A1:A4')->getFont()->setName('Calibri');
        $sheet->mergeCells('A1:E1');
        $sheet->mergeCells('A2:E2');
        $sheet->mergeCells('A3:E3');
        $sheet->mergeCells('A4:E4');
        foreach (['A1', 'A2', 'A3', 'A4'] as $cell) {
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // ---- Header tabel ----
        $headerRow = 6;
        $headers   = ['Tgl', 'Perkiraan', 'Ref.', 'Debet', 'Kredit'];
        foreach ($headers as $col => $h) {
            $cell = chr(65 + $col).$headerRow;
            $sheet->setCellValue($cell, $h);
            $sheet->getStyle($cell)->getFont()->setBold(true)->setColor(
                (new \PhpOffice\PhpSpreadsheet\Style\Color)->setARGB('FFFFFFFF')
            );
            $sheet->getStyle($cell)->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FFB5121B');
        }
        $sheet->getStyle('D'.$headerRow.':E'.$headerRow)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // ---- Data ----
        $row = $headerRow + 1;
        foreach ($entries as $entry) {
            $debitLines  = $entry->lines->filter(fn ($l) => (float) $l->debit > 0)->values();
            $creditLines = $entry->lines->filter(fn ($l) => (float) $l->credit > 0)->values();
            $allLines    = $debitLines->concat($creditLines);

            foreach ($allLines as $lineIdx => $line) {
                $isDebit = (float) $line->debit > 0;

                // Tgl: hanya di baris pertama
                $sheet->setCellValue('A'.$row, $lineIdx === 0 ? $entry->entry_date->format('d/m/Y') : '');

                // Perkiraan: kredit menjorok dengan spasi
                $perkiraan = ($isDebit ? '' : '     ') . ($line->account?->name ?? '');
                if (! $isDebit && $lineIdx === count($allLines) - 1) {
                    $perkiraan .= "\n    ".$entry->description.' · '.($entry->transaction?->transaction_number ?? '');
                    $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true);
                }
                $sheet->setCellValue('B'.$row, $perkiraan);

                // Ref
                $sheet->setCellValue('C'.$row, $line->account?->code ?? '');

                // Debet / Kredit — angka numerik agar bisa dikalkulasi
                $sheet->setCellValue('D'.$row, $isDebit ? (float) $line->debit : '');
                $sheet->setCellValue('E'.$row, (! $isDebit) ? (float) $line->credit : '');

                $sheet->getStyle('D'.$row.':E'.$row)
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $sheet->getStyle('D'.$row.':E'.$row)
                    ->getNumberFormat()->setFormatCode('"Rp "#,##0');

                if (! $isDebit) {
                    $sheet->getStyle('B'.$row)->getFont()->setItalic(true)->getColor()->setARGB('FF6B7280');
                }

                $row++;
            }

            // Pemisah antar-jurnal
            $sheet->getStyle('A'.$row.':E'.$row)->getBorders()->getTop()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFD1D5DB');
            $row++;
        }

        // ---- Baris Jumlah ----
        $sheet->setCellValue('C'.$row, 'Jumlah');
        $sheet->setCellValue('D'.$row, (float) $grandDebit);
        $sheet->setCellValue('E'.$row, (float) $grandCredit);

        $totalStyle = $sheet->getStyle('A'.$row.':E'.$row);
        $totalStyle->getFont()->setBold(true)->setColor(
            (new \PhpOffice\PhpSpreadsheet\Style\Color)->setARGB('FFFFFFFF')
        );
        $totalStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFB5121B');
        $sheet->getStyle('C'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('D'.$row.':E'.$row)
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('D'.$row.':E'.$row)->getNumberFormat()->setFormatCode('"Rp "#,##0');

        // ---- Lebar kolom ----
        $sheet->getColumnDimension('A')->setWidth(12);
        $sheet->getColumnDimension('B')->setWidth(42);
        $sheet->getColumnDimension('C')->setWidth(12);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(18);

        // ---- Tulis ke file temp ----
        $filename = 'jurnal-umum-'.now()->format('Ymd').'.xlsx';
        $tmpPath  = tempnam(sys_get_temp_dir(), 'journal_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // ---- Helper ----

    private function fetchEntries(Request $request): array
    {
        $dateFrom = (string) $request->string('from');
        $dateTo   = (string) $request->string('to');

        $collection = JournalEntry::query()
            ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
            ->with([
                'transaction',
                'lines.account' => fn ($q) => $q->select('id', 'code', 'name'),
            ])
            ->when($dateFrom !== '', fn ($q) => $q->where('entry_date', '>=', $dateFrom))
            ->when($dateTo !== '',   fn ($q) => $q->where('entry_date', '<=', $dateTo))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $grandDebit  = '0.00';
        $grandCredit = '0.00';

        $collection->each(function (JournalEntry $entry) use (&$grandDebit, &$grandCredit) {
            $d = '0.00';
            $c = '0.00';
            foreach ($entry->lines as $line) {
                $d = bcadd($d, (string) $line->debit, 2);
                $c = bcadd($c, (string) $line->credit, 2);
            }
            $entry->totalDebitAmount  = $d;
            $entry->totalCreditAmount = $c;
            $grandDebit  = bcadd($grandDebit, $d, 2);
            $grandCredit = bcadd($grandCredit, $c, 2);
        });

        $parts = [];
        if ($dateFrom !== '') {
            $parts[] = 'dari '.date('d/m/Y', strtotime($dateFrom));
        }
        if ($dateTo !== '') {
            $parts[] = 'sampai '.date('d/m/Y', strtotime($dateTo));
        }
        $periodLabel = $parts ? implode(' ', $parts) : 'Semua Periode';

        return [$collection, $grandDebit, $grandCredit, $periodLabel];
    }
}

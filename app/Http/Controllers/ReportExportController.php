<?php

namespace App\Http\Controllers;

use App\Exports\InvoiceExport;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Fase 4A (PRD v1.4 F11) — ekspor laporan tagihan ke Excel (.xlsx).
 * Opsi CSV dihapus sepenuhnya. Filter hanya Tahun Ajaran dan Bulan.
 */
class ReportExportController extends Controller
{
    public function invoices(Request $request): BinaryFileResponse
    {
        $ay    = $request->integer('ay') ?: null;
        $month = (string) $request->string('month'); // 'YYYY-MM' atau ''

        AuditLogger::log('export_report', null, 'Mengekspor laporan tagihan (Excel)');

        $filename = 'laporan-tagihan-'.now()->format('Ymd').'.xlsx';

        return Excel::download(new InvoiceExport($ay, $month), $filename);
    }
}

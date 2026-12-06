<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Transaction;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Fase 4A (PRD v1.4 F10/F11) — Laporan Keuangan PDF (kop + logo E-Skul).
 * Hanya transaksi berstatus 'posted'. Filter: Tahun Ajaran dan Bulan.
 * Hanya Bendahara dan Kepala Sekolah yang boleh mengakses.
 */
class FinancialReportPdfController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user && in_array($user->role->value, ['bendahara', 'kepala_sekolah']),
            403,
            'Akses ditolak.',
        );

        $ay    = $request->integer('ay') ?: null;
        $month = (string) $request->string('month'); // 'YYYY-MM' atau ''

        $query = Transaction::query()
            ->with(['debitAccount', 'creditAccount', 'creator'])
            ->where('status', 'posted')
            ->when($ay, fn ($q) => $q->whereHas('journalEntry', fn ($je) =>
                $je->whereHas('transaction.journalEntry', fn ($inner) => $inner)
            ))
            ->orderBy('transaction_date')
            ->orderBy('transaction_number');

        // Filter Tahun Ajaran lewat relasi invoice → academic_year_id.
        // Karena transaksi tidak langsung menyimpan academic_year_id, filter
        // lewat payment→invoice untuk SPP tunai; transaksi manual tidak
        // punya relasi itu sehingga bila filter TA aktif, hanya SPP tunai
        // yang terkena filter. Ini sesuai scope PRD v1.4 F11.
        if ($ay) {
            $query->where(function ($q) use ($ay) {
                $q->whereHas('payment.invoice', fn ($qi) => $qi->where('academic_year_id', $ay))
                  ->orWhereDoesntHave('payment'); // jurnal manual tetap tampil
            });
        }

        if ($month !== '') {
            $year  = (int) substr($month, 0, 4);
            $m     = (int) substr($month, 5, 2);
            $query->whereYear('transaction_date', $year)
                  ->whereMonth('transaction_date', $m);
        }

        $transactions = $query->get();

        $totalDebit  = $transactions->sum(fn ($t) => (float) $t->amount);
        $totalCredit = $totalDebit; // setiap transaksi balanced (debit = kredit)

        $academicYear = $ay ? AcademicYear::find($ay) : null;

        AuditLogger::log('export_report', null, 'Mengunduh laporan keuangan PDF');

        $pdf = Pdf::loadView('pdf.financial-report', [
            'transactions' => $transactions,
            'totalDebit'   => $totalDebit,
            'totalCredit'  => $totalCredit,
            'academicYear' => $academicYear,
            'month'        => $month,
            'generatedAt'  => now(),
            'generatedBy'  => $user->name,
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-keuangan-'.now()->format('Ymd').'.pdf';

        return $pdf->download($filename);
    }
}

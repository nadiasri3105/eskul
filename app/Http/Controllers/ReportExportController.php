<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    protected function csvResponse(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        AuditLogger::log('export_report', null, "Mengekspor laporan: {$filename}");

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fputs($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function invoices(Request $request): StreamedResponse
    {
        $query = Invoice::query()
            ->with(['student.class', 'paymentType', 'academicYear'])
            ->when($request->integer('ay'), fn ($q) => $q->where('academic_year_id', $request->integer('ay')))
            ->when($request->integer('class'), fn ($q) => $q->whereHas('student', fn ($qs) => $qs->where('class_id', $request->integer('class'))))
            ->when($request->integer('type'), fn ($q) => $q->where('payment_type_id', $request->integer('type')))
            ->when($request->string('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest();

        $rows = $query->cursor()->map(fn ($i) => [
            $i->invoice_number,
            $i->student->name,
            $i->student->nis,
            $i->student->class?->name,
            $i->paymentType->name,
            $i->period,
            $i->amount,
            $i->paid_amount,
            $i->remaining_amount,
            $i->due_date->format('Y-m-d'),
            $i->status,
        ]);

        return $this->csvResponse('laporan-tagihan-'.now()->format('Ymd').'.csv', [
            'No Tagihan', 'Siswa', 'NIS', 'Kelas', 'Jenis', 'Periode', 'Nominal', 'Terbayar', 'Sisa', 'Jatuh Tempo', 'Status',
        ], $rows);
    }

    public function income(Request $request): StreamedResponse
    {
        $query = Payment::verified()
            ->with(['invoice.student.class', 'invoice.paymentType', 'submittedBy'])
            ->when($request->integer('ay'), fn ($q) => $q->whereHas('invoice', fn ($qi) => $qi->where('academic_year_id', $request->integer('ay'))))
            ->when($request->integer('class'), fn ($q) => $q->whereHas('invoice.student', fn ($qs) => $qs->where('class_id', $request->integer('class'))))
            ->when($request->string('month'), fn ($q) => $q->whereYear('payment_date', substr($request->string('month'), 0, 4))->whereMonth('payment_date', substr($request->string('month'), 5, 2)))
            ->when($request->string('method'), fn ($q) => $q->where('payment_method', $request->string('method')))
            ->latest();

        $rows = $query->cursor()->map(fn ($p) => [
            $p->transaction_number,
            $p->invoice->student->name ?? '',
            $p->invoice->student->nis ?? '',
            $p->invoice->student->class?->name ?? '',
            $p->invoice->paymentType->name ?? '',
            $p->invoice->period ?? '',
            $p->amount,
            $p->payment_method,
            $p->payment_date->format('Y-m-d'),
            $p->submittedBy->name ?? '',
        ]);

        return $this->csvResponse('laporan-penerimaan-'.now()->format('Ymd').'.csv', [
            'No Transaksi', 'Siswa', 'NIS', 'Kelas', 'Jenis', 'Periode', 'Nominal', 'Metode', 'Tanggal', 'Verifikator/Penerima',
        ], $rows);
    }

    public function arrears(Request $request): StreamedResponse
    {
        $query = Invoice::query()
            ->with(['student.class', 'paymentType', 'academicYear'])
            ->where('status', '!=', 'paid')
            ->where('due_date', '<', now()->toDateString())
            ->when($request->integer('ay'), fn ($q) => $q->where('academic_year_id', $request->integer('ay')))
            ->when($request->integer('class'), fn ($q) => $q->whereHas('student', fn ($qs) => $qs->where('class_id', $request->integer('class'))))
            ->orderBy('due_date');

        $rows = $query->cursor()->map(fn ($i) => [
            $i->invoice_number,
            $i->student->name,
            $i->student->nis,
            $i->student->class?->name,
            $i->paymentType->name,
            $i->period,
            $i->amount,
            $i->paid_amount,
            $i->remaining_amount,
            $i->due_date->format('Y-m-d'),
        ]);

        return $this->csvResponse('laporan-tunggakan-'.now()->format('Ymd').'.csv', [
            'No Tagihan', 'Siswa', 'NIS', 'Kelas', 'Jenis', 'Periode', 'Nominal', 'Terbayar', 'Tunggakan', 'Jatuh Tempo',
        ], $rows);
    }
}

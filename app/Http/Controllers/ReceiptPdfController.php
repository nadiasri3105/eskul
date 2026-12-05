<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Fase 2b (PRD v1.4 F08) — unduh kwitansi sebagai PDF.
 * Hanya Bendahara dan Wali pemilik pembayaran yang boleh mengakses.
 */
class ReceiptPdfController extends Controller
{
    public function __invoke(Request $request, Payment $payment)
    {
        $user = $request->user();

        $allowed = $user->isBendahara()
            || ($user->isWali() && $payment->submitted_by === $user->id);

        abort_unless($allowed, 403, 'Anda tidak berhak mengakses kwitansi ini.');
        abort_unless($payment->status === 'verified', 404, 'Kwitansi hanya tersedia untuk pembayaran yang terverifikasi.');

        $payment->load([
            'invoice.student.class',
            'invoice.paymentType',
            'invoice.academicYear',
            'verifications.verifiedBy',
            'submittedBy',
        ]);

        $pdf = Pdf::loadView('pdf.receipt', ['payment' => $payment])
            ->setPaper('a5', 'portrait');

        return $pdf->download('kwitansi-'.$payment->transaction_number.'.pdf');
    }
}

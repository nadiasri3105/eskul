<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Fase 2b (PRD v1.4 F08) — unduh kwitansi sebagai PDF.
 * Hanya Bendahara dan Wali yang memiliki siswa terkait yang boleh mengakses.
 * PRD v1.5 F08: akses berdasarkan kepemilikan siswa, bukan submitted_by.
 */
class ReceiptPdfController extends Controller
{
    public function __invoke(Request $request, Payment $payment)
    {
        $user = $request->user();

        $allowed = $user->isBendahara()
            || ($user->isWali() && $this->waliOwnsPayment($user, $payment));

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

    private function waliOwnsPayment(\App\Models\User $user, Payment $payment): bool
    {
        $guardian = $user->guardian;
        if (! $guardian) {
            return false;
        }
        $studentId = $payment->invoice?->student_id;
        if (! $studentId) {
            return false;
        }
        return $guardian->students()->where('students.id', $studentId)->exists();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Fase 2b (PRD v1.4 F08) — akses bukti pembayaran.
 *
 * Bendahara: pratinjau inline (stream, tanpa tombol unduh).
 * Wali: boleh mengakses bukti jika siswa dari tagihan terhubung dengan guardian mereka.
 * PRD v1.5 F08: akses berdasarkan kepemilikan siswa, bukan submitted_by.
 */
class PaymentProofController extends Controller
{
    public function __invoke(Request $request, Payment $payment)
    {
        $user = $request->user();

        $allowed = $user->isBendahara()
            || ($user->isWali() && $this->waliOwnsPayment($user, $payment));

        abort_unless($allowed, 403, 'Anda tidak berhak mengakses berkas ini.');
        abort_unless($payment->proof_path, 404, 'Bukti pembayaran tidak tersedia.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($payment->proof_path), 404, 'Berkas tidak ditemukan.');

        $mime    = $disk->mimeType($payment->proof_path) ?: 'application/octet-stream';
        $content = $disk->get($payment->proof_path);

        // Bendahara: selalu inline (pratinjau, bukan unduh).
        // Wali: tetap inline juga (PRD F08: "preview, unduh, cetak" ada di Riwayat).
        return response($content, 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline; filename="bukti-'.$payment->transaction_number.'"',
            'Cache-Control'       => 'private, no-store',
        ]);
    }

    private function waliOwnsPayment(\App\Models\User $user, Payment $payment): bool
    {
        $guardian = $user->guardian;
        if (! $guardian) {
            return false;
        }
        $studentId = $payment->invoice?->student_id ?? $payment->load('invoice')->invoice?->student_id;
        if (! $studentId) {
            return false;
        }
        return $guardian->students()->where('students.id', $studentId)->exists();
    }
}

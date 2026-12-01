<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentProofController extends Controller
{
    /**
     * Securely serve a payment proof file. Only the bendahara and the
     * wali who submitted the payment may access it (prevents IDOR).
     */
    public function __invoke(Request $request, Payment $payment)
    {
        $user = $request->user();

        $allowed = $user->isBendahara()
            || ($user->isWali() && $payment->submitted_by === $user->id);

        abort_unless($allowed, 403, 'Anda tidak berhak mengakses berkas ini.');
        abort_unless($payment->proof_path, 404, 'Bukti pembayaran tidak tersedia.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($payment->proof_path), 404, 'Berkas tidak ditemukan.');

        return $disk->download($payment->proof_path, 'bukti-'.$payment->transaction_number.'.png');
    }
}

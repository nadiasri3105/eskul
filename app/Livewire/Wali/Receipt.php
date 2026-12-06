<?php

namespace App\Livewire\Wali;

use App\Models\Payment;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.print', ['title' => 'Kwitansi Pembayaran'])]
class Receipt extends Component
{
    public Payment $payment;

    public function mount(Payment $payment): void
    {
        $user = auth()->user();

        $allowed = $user->isBendahara()
            || ($user->isWali() && $this->waliOwnsPayment($user, $payment));

        abort_unless($allowed, 403, 'Anda tidak berhak mengakses kwitansi ini.');
        abort_unless($payment->status === 'verified', 404, 'Kwitansi hanya tersedia untuk pembayaran yang terverifikasi.');

        $this->payment = $payment->load([
            'invoice.student.class',
            'invoice.paymentType',
            'invoice.academicYear',
            'verifications.verifiedBy',
            'submittedBy',
        ]);
    }

    public function render()
    {
        return view('livewire.wali.receipt', ['payment' => $this->payment]);
    }

    /**
     * Cek apakah wali memiliki akses ke payment ini:
     * siswa dari tagihan harus terhubung (approved) dengan guardian user ini.
     */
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

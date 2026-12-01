<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;

/**
 * Otorisasi backend untuk komponen operasional keuangan bendahara
 * (tagihan, pembayaran, verifikasi, riwayat aktivitas).
 *
 * Hook trait boot{NamaTrait} Livewire dijalankan pada setiap request,
 * termasuk aksi yang dipanggil langsung dari client.
 */
trait RequiresBendahara
{
    public function bootRequiresBendahara(): void
    {
        $user = auth()->user();

        abort_unless($user !== null && $user->role === Role::Bendahara, 403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}

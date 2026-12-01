<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;

/**
 * Otorisasi backend untuk komponen laporan yang dipakai bersama
 * bendahara dan kepala sekolah.
 *
 * Hook trait boot{NamaTrait} Livewire dijalankan pada setiap request,
 * termasuk aksi yang dipanggil langsung dari client.
 */
trait RequiresBendaharaOrKepala
{
    public function bootRequiresBendaharaOrKepala(): void
    {
        $user = auth()->user();

        abort_unless($user !== null && in_array($user->role, [Role::Bendahara, Role::KepalaSekolah], true), 403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}

<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;

/**
 * Otorisasi backend untuk komponen Kepala Sekolah (persetujuan koreksi).
 * Dijalankan pada setiap request Livewire, termasuk aksi yang dipanggil
 * langsung dari client setelah komponen dimuat sah.
 */
trait RequiresKepalaSekolah
{
    public function bootRequiresKepalaSekolah(): void
    {
        $user = auth()->user();

        abort_unless($user !== null && $user->role === Role::KepalaSekolah, 403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}

<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;

/**
 * Otorisasi backend untuk komponen data induk (PRD 2.2, 6.3 no. 1B).
 *
 * Livewire memanggil hook trait boot{NamaTrait} pada setiap request
 * (render awal maupun setiap aksi), sehingga semua aksi komponen
 * dicek peran adminnya di server, bukan hanya disembunyikan di menu.
 */
trait RequiresAdmin
{
    public function bootRequiresAdmin(): void
    {
        $user = auth()->user();

        abort_unless($user !== null && $user->role === Role::Admin, 403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}

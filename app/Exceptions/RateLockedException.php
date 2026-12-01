<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat nominal tarif yang sudah dipakai tagihan diubah (PRD F07:
 * tagihan memakai snapshot nominal; tarif terkunci).
 */
class RateLockedException extends RuntimeException
{
    public static function forRate(): self
    {
        return new self(
            'Nominal tarif tidak dapat diubah karena sudah digunakan pada tagihan yang telah terbit. '
            .'Nonaktifkan tarif ini dan buat tarif baru untuk nominal yang berbeda.'
        );
    }
}

<?php

namespace App\Enums;

enum AccountType: string
{
    case Aset = 'aset';
    case Kewajiban = 'kewajiban';
    case Ekuitas = 'ekuitas';
    case Pendapatan = 'pendapatan';
    case Beban = 'beban';

    /**
     * Saldo normal wajib konsisten dengan tipe:
     * aset & beban = debit; kewajiban, ekuitas, pendapatan = kredit.
     */
    public function normalBalance(): NormalBalance
    {
        return match ($this) {
            self::Aset, self::Beban => NormalBalance::Debit,
            self::Kewajiban, self::Ekuitas, self::Pendapatan => NormalBalance::Kredit,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Aset => 'Aset',
            self::Kewajiban => 'Kewajiban',
            self::Ekuitas => 'Ekuitas',
            self::Pendapatan => 'Pendapatan',
            self::Beban => 'Beban',
        };
    }

    /**
     * Nilai valid untuk aturan validasi `in:...`.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}

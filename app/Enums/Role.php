<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Bendahara = 'bendahara';
    case Wali = 'wali';
    case KepalaSekolah = 'kepala_sekolah';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Bendahara => 'Bendahara',
            self::Wali => 'Orang Tua/Wali',
            self::KepalaSekolah => 'Kepala Sekolah',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all();
    }
}

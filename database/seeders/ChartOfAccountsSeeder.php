<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Models\ChartOfAccount;
use Illuminate\Database\Seeder;

/**
 * Fase 3 Butir 1 (PRD F06) — Bagan akun dasar sekolah.
 *
 * Aman dijalankan ulang di database berisi data: updateOrCreate
 * berdasarkan kode, TANPA truncate.
 *
 * PERHATIAN: daftar akun berikut adalah USULAN dan PERLU DIKONFIRMASI
 * oleh sekolah (nama akun, kode, dan kelengkapannya) sebelum dipakai
 * untuk pembukuan resmi.
 */
class ChartOfAccountsSeeder extends Seeder
{
    /**
     * Daftar akun usulan (PERLU DIKONFIRMASI oleh sekolah).
     * Saldo normal otomatis mengikuti tipe, bukan hardcode.
     */
    public static function defaultAccounts(): array
    {
        return [
            ['code' => '1-1000', 'name' => 'Kas',                    'type' => AccountType::Aset->value],
            ['code' => '1-1100', 'name' => 'Bank',                   'type' => AccountType::Aset->value],
            ['code' => '1-1200', 'name' => 'Piutang SPP',            'type' => AccountType::Aset->value],
            ['code' => '2-2100', 'name' => 'Utang Sementara',        'type' => AccountType::Kewajiban->value],
            ['code' => '3-3000', 'name' => 'Saldo Dana Sekolah',     'type' => AccountType::Ekuitas->value],
            ['code' => '4-4000', 'name' => 'Pendapatan SPP',         'type' => AccountType::Pendapatan->value],
            ['code' => '4-4100', 'name' => 'Pendapatan Lain-lain',   'type' => AccountType::Pendapatan->value],
            ['code' => '5-5000', 'name' => 'Beban Operasional',      'type' => AccountType::Beban->value],
            ['code' => '5-5100', 'name' => 'Beban Honorarium',       'type' => AccountType::Beban->value],
            ['code' => '5-5200', 'name' => 'Beban Listrik dan Air', 'type' => AccountType::Beban->value],
            ['code' => '5-5300', 'name' => 'Beban ATK',              'type' => AccountType::Beban->value],
            ['code' => '5-5400', 'name' => 'Beban Pemeliharaan',     'type' => AccountType::Beban->value],
        ];
    }

    public function run(): void
    {
        foreach (self::defaultAccounts() as $account) {
            ChartOfAccount::updateOrCreate(
                ['code' => $account['code']],
                [
                    'name' => $account['name'],
                    'type' => $account['type'],
                    'normal_balance' => ChartOfAccount::normalBalanceFor($account['type'])->value,
                    'is_active' => true,
                ]
            );
        }

        if ($this->command ?? null) {
            $this->command->info('Bagan akun dasar tersebar/diperbarui: '.count(self::defaultAccounts()).' akun (usulan, perlu konfirmasi sekolah).');
        }
    }
}

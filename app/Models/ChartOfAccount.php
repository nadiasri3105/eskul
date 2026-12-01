<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\NormalBalance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChartOfAccount extends Model
{
    /**
     * Nama tabel/kolom jurnal yang dicek isUsed().
     *
     * PENTING: butir jurnal (Fase 3 berikutnya) WAJIB memakai nama ini,
     * atau memperbarui konstanta di bawah. Kalau nama tabel jurnal berbeda
     * dan konstanta tidak diperbarui, isUsed() akan selalu false dan
     * akun yang sudah dipakai bisa terhapus. Lihat README (bagian Bagan Akun).
     */
    public const JOURNAL_ENTRIES_TABLE = 'journal_entries';

    public const JOURNAL_LINES_TABLE = 'journal_entry_lines';

    public const JOURNAL_LINES_ACCOUNT_FK = 'chart_of_account_id';

    protected $table = 'chart_of_accounts';

    protected $fillable = [
        'code',
        'name',
        'type',
        'normal_balance',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Apakah akun sudah dipakai di jurnal?
     *
     * Aman saat tabel jurnal belum ada (Fase 3 butir jurnal belum
     * dikerjakan): cek Schema::hasTable dulu, baru query baris jurnal.
     */
    public function isUsed(): bool
    {
        if (! Schema::hasTable(self::JOURNAL_LINES_TABLE)) {
            return false;
        }

        return DB::table(self::JOURNAL_LINES_TABLE)
            ->where(self::JOURNAL_LINES_ACCOUNT_FK, $this->getKey())
            ->exists();
    }

    /**
     * Akun terpakai terkunci: kode, tipe, dan saldo normal tidak boleh
     * diubah (hanya nama dan status aktif). Penghapusan permanen
     * hanya untuk akun yang belum dipakai.
     */
    public function isLocked(): bool
    {
        return $this->isUsed();
    }

    /**
     * Saldo normal yang benar untuk sebuah tipe (dipakai untuk
     * mengisi otomatis dan memvalidasi konsistensi di server).
     */
    public static function normalBalanceFor(string $type): NormalBalance
    {
        return AccountType::from($type)->normalBalance();
    }
}

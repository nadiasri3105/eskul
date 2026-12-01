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
     * PENTING: migrasi jurnal dan transaksi WAJIB memakai nama ini,
     * atau memperbarui konstanta di bawah. Kalau nama tabel jurnal
     * berbeda dan konstanta tidak diperbarui, isUsed() akan selalu
     * false dan akun yang sudah dipakai bisa terhapus.
     */
    public const JOURNAL_ENTRIES_TABLE = 'journal_entries';

    public const JOURNAL_LINES_TABLE = 'journal_entry_lines';

    public const JOURNAL_LINES_ACCOUNT_FK = 'chart_of_account_id';

    public const TRANSACTIONS_TABLE = 'transactions';

    public const TRANSACTIONS_DEBIT_FK = 'debit_account_id';

    public const TRANSACTIONS_CREDIT_FK = 'credit_account_id';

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
     * Apakah akun sudah dipakai di jurnal atau transaksi?
     *
     * True bila ada baris jurnal pada akun ini, ATAU ada transaksi
     * (draft maupun posted) yang memakai akun ini sebagai akun debit
     * atau kredit. Aman saat tabel jurnal/transaksi belum ada:
     * cek Schema::hasTable/hasColumn dulu, baru query.
     */
    public function isUsed(): bool
    {
        // Baris jurnal (hanya ada untuk transaksi posted).
        if (Schema::hasTable(self::JOURNAL_LINES_TABLE)
            && Schema::hasColumn(self::JOURNAL_LINES_TABLE, self::JOURNAL_LINES_ACCOUNT_FK)
        ) {
            $used = DB::table(self::JOURNAL_LINES_TABLE)
                ->where(self::JOURNAL_LINES_ACCOUNT_FK, $this->getKey())
                ->exists();

            if ($used) {
                return true;
            }
        }

        // Transaksi (draft atau posted) memakai akun ini sebagai
        // akun debit atau kredit.
        if (Schema::hasTable(self::TRANSACTIONS_TABLE)
            && Schema::hasColumn(self::TRANSACTIONS_TABLE, self::TRANSACTIONS_DEBIT_FK)
            && Schema::hasColumn(self::TRANSACTIONS_TABLE, self::TRANSACTIONS_CREDIT_FK)
        ) {
            $used = DB::table(self::TRANSACTIONS_TABLE)
                ->where(fn ($query) => $query
                    ->where(self::TRANSACTIONS_DEBIT_FK, $this->getKey())
                    ->orWhere(self::TRANSACTIONS_CREDIT_FK, $this->getKey()))
                ->exists();

            if ($used) {
                return true;
            }
        }

        return false;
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
     * Guard hapus: akun terpakai ditolak di sini dengan pesan yang
     * jelas, sebelum FK database sempat melempar error. Ini backstop
     * untuk semua jalur penghapusan (tidak hanya tombol UI).
     */
    protected static function booted(): void
    {
        static::deleting(function (self $account): void {
            if ($account->isUsed()) {
                throw new \RuntimeException(
                    'Akun "'.$account->code.' - '.$account->name.'" sudah dipakai di transaksi/jurnal dan tidak dapat dihapus. Nonaktifkan saja untuk berhenti memakainya.'
                );
            }
        });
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

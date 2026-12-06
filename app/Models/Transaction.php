<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use RuntimeException;

class Transaction extends Model
{
    /**
     * Prefix nomor bukti. Beda dari prefix TRX- milik tabel payments
     * supaya nomor bukti transaksi keuangan tidak tertukar dengan nomor
     * pembayaran SPP. Format: BKT-YYYYMM-###### (urut per bulan).
     */
    public const NUMBER_PREFIX = 'BKT-';

    protected $fillable = [
        'transaction_number',
        'transaction_type',
        'transaction_date',
        'description',
        'amount',
        'status',
        'debit_account_id',
        'credit_account_id',
        'payment_id',
        'created_by',
        'posted_by',
        'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
            'status' => TransactionStatus::class,
            'posted_at' => 'datetime',
        ];
    }

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    public function debitAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'debit_account_id');
    }

    public function creditAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'credit_account_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function journalEntry(): HasOne
    {
        return $this->hasOne(JournalEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(TransactionCorrection::class);
    }

    /**
     * True bila transaksi ini adalah jurnal pembalik dari sebuah koreksi
     * (transaction_corrections.reversal_transaction_id menunjuk sini).
     * Transaksi pembalik tidak boleh dikoreksi lagi.
     */
    public function isReversal(): bool
    {
        return TransactionCorrection::where('reversal_transaction_id', $this->getKey())->exists();
    }

    /**
     * True bila transaksi ini adalah jurnal pengganti dari sebuah koreksi.
     * Transaksi pengganti boleh dikoreksi seperti transaksi biasa.
     */
    public function isReplacement(): bool
    {
        return TransactionCorrection::where('replacement_transaction_id', $this->getKey())->exists();
    }

    // -------------------------------------------------------------------------
    // Jenis transaksi
    // -------------------------------------------------------------------------

    /**
     * Transaksi SPP otomatis (dibuat PaymentService saat mencatat
     * pembayaran / verifikasi transfer). Read-only: tidak boleh
     * diubah, dihapus, atau diposting manual oleh pengguna.
     */
    public function isSpp(): bool
    {
        return in_array($this->transaction_type, ['spp_tunai', 'spp_transfer'], true);
    }

    /** Label jenis transaksi untuk tampilan. */
    public function typeLabel(): string
    {
        return match ($this->transaction_type) {
            'spp_tunai' => 'SPP Tunai',
            'spp_transfer' => 'SPP Transfer',
            'koreksi' => 'Koreksi',
            default => 'Umum',
        };
    }

    // -------------------------------------------------------------------------
    // Guard status (semua cek memakai status ASLI, bukan status baru)
    // -------------------------------------------------------------------------

    protected static function booted(): void
    {
        static::updating(function (self $transaction): void {
            $originalStatus = $transaction->getOriginal('status');

            // Transaksi posted tidak boleh diubah apa pun.
            if ($originalStatus === TransactionStatus::Posted) {
                throw new RuntimeException(
                    'Transaksi sudah diposting dan tidak dapat diubah. Gunakan mekanisme koreksi transaksi.'
                );
            }

            // Transisi draft -> posted hanya boleh mengubah status,
            // posted_at, posted_by, dan payment_id (dipakai
            // AccountingService::post() untuk mengaitkan payment SPP
            // tunai draft saat diposting).
            if ($originalStatus === TransactionStatus::Draft
                && $transaction->status === TransactionStatus::Posted
            ) {
                $dirty = array_keys($transaction->getDirty());
                $illegal = array_diff($dirty, ['status', 'posted_at', 'posted_by', 'payment_id', 'updated_at']);

                if ($illegal !== []) {
                    throw new RuntimeException(
                        'Posting tidak boleh mengubah data transaksi lain ('
                        .implode(', ', $illegal).'). Ubah transaksi saat masih draft.'
                    );
                }
            }
        });

        static::deleting(function (self $transaction): void {
            if ($transaction->getOriginal('status') === TransactionStatus::Posted) {
                throw new RuntimeException(
                    'Transaksi sudah diposting dan tidak dapat dihapus. Gunakan mekanisme koreksi transaksi.'
                );
            }
        });
    }

    // -------------------------------------------------------------------------
    // Nomor bukti
    // -------------------------------------------------------------------------

    /**
     * Nomor bukti berikutnya untuk tanggal tertentu, urut per bulan.
     *
     * Nomor dihitung dari nomor terbesar bulan itu, lalu dijaga unik
     * dengan pemeriksaan exists. Perlombuan antar-proses tetap mungkin;
     * AccountingService membungkus simpanan dengan retry savepoint.
     */
    public static function generateNumber(CarbonInterface|string $date): string
    {
        $prefix = self::NUMBER_PREFIX.Carbon::parse($date)->format('Ym').'-';

        $maxSeq = static::query()
            ->where('transaction_number', 'like', $prefix.'%')
            ->pluck('transaction_number')
            ->map(fn ($number) => (int) substr($number, strlen($prefix)))
            ->max() ?? 0;

        do {
            $maxSeq++;
            $number = $prefix.str_pad((string) $maxSeq, 6, '0', STR_PAD_LEFT);
        } while (static::where('transaction_number', $number)->exists());

        return $number;
    }
}

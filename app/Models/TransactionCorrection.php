<?php

namespace App\Models;

use App\Enums\CorrectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengajuan koreksi transaksi posted (PRD workflow C).
 *
 * Dibuat hanya oleh CorrectionService. Setelah disetujui, koreksi
 * diterapkan sebagai jurnal pembalik (+ jurnal pengganti bila ada
 * data_after); transaksi asal tidak pernah diubah.
 */
class TransactionCorrection extends Model
{
    protected $fillable = [
        'transaction_id',
        'reason',
        'data_before',
        'data_after',
        'status',
        'proposed_by',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'reversal_transaction_id',
        'replacement_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'data_before' => 'array',
            'data_after' => 'array',
            'status' => CorrectionStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    // ---------------------------------------------------------------------
    // Relasi
    // ---------------------------------------------------------------------

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function reversalTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'reversal_transaction_id');
    }

    public function replacementTransaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'replacement_transaction_id');
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ---------------------------------------------------------------------
    // Predikat
    // ---------------------------------------------------------------------

    public function isPending(): bool
    {
        return $this->status === CorrectionStatus::Diajukan;
    }

    /** Nama akun debit/kredit dari snapshot, untuk tampilan sebelum/sesudah. */
    public function accountNames(string $key): string
    {
        $id = $this->data_before[$key] ?? null;

        if ($id === null) {
            return '-';
        }

        $account = ChartOfAccount::find($id);

        return $account === null ? '-' : $account->code.' '.$account->name;
    }
}

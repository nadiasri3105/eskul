<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Jurnal umum: satu entri per transaksi yang diposting (unique
 * transaction_id). Dibuat hanya oleh AccountingService::post().
 */
class JournalEntry extends Model
{
    protected $fillable = [
        'transaction_id',
        'entry_date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'entry_date' => 'date',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    /**
     * Total debit jurnal (string decimal, dibandingkan dengan bccomp).
     */
    public function totalDebit(): string
    {
        return (string) $this->lines()->sum('debit');
    }

    /**
     * Total kredit jurnal.
     */
    public function totalCredit(): string
    {
        return (string) $this->lines()->sum('credit');
    }
}

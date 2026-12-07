<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRD v1.5 F16 — Jurnal Pembalik.
 *
 * Status: draft, diajukan, disetujui, ditolak, dibatalkan.
 */
class ReversalRequest extends Model
{
    protected $fillable = [
        'source_journal_entry_id',
        'reversal_journal_entry_id',
        'reversal_date',
        'reason',
        'status',
        'created_by',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'reversal_date' => 'date',
            'submitted_at'  => 'datetime',
            'reviewed_at'   => 'datetime',
        ];
    }

    // ---- Relations ----

    public function sourceEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'source_journal_entry_id');
    }

    public function reversalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'reversal_journal_entry_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ---- Status helpers ----

    public function isDraft(): bool      { return $this->status === 'draft'; }
    public function isSubmitted(): bool  { return $this->status === 'diajukan'; }
    public function isApproved(): bool   { return $this->status === 'disetujui'; }
    public function isRejected(): bool   { return $this->status === 'ditolak'; }
    public function isCancelled(): bool  { return $this->status === 'dibatalkan'; }

    public function canBeSubmitted(): bool  { return $this->isDraft() || $this->isRejected(); }
    public function canBeCancelled(): bool  { return $this->isDraft() || $this->isRejected(); }
    public function canBeReviewed(): bool   { return $this->isSubmitted(); }

    // ---- Scope: pending review ----
    public function scopePending($query)
    {
        return $query->where('status', 'diajukan');
    }

    /**
     * Apakah jurnal sumber sudah pernah dibalik (ada reversal yang disetujui)?
     */
    public static function sourceAlreadyReversed(int $sourceJournalEntryId): bool
    {
        return self::where('source_journal_entry_id', $sourceJournalEntryId)
            ->whereIn('status', ['diajukan', 'disetujui'])
            ->exists();
    }
}

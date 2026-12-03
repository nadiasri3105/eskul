<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan penautan wali-siswa dari pendaftaran mandiri Orang Tua/Wali.
 *
 * Status: 'pending' | 'approved' | 'rejected'
 *
 * @property int         $id
 * @property int         $guardian_id
 * @property int         $student_id
 * @property string      $status
 * @property string|null $notes
 * @property int|null    $reviewed_by
 * @property \Carbon\Carbon|null $reviewed_at
 * @property \Carbon\Carbon      $created_at
 * @property \Carbon\Carbon      $updated_at
 */
class GuardianLinkRequest extends Model
{
    protected $fillable = [
        'guardian_id',
        'student_id',
        'status',
        'notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    // ---- Relasi ----

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** Admin yang memutuskan permintaan ini. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ---- Scope ----

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'rejected');
    }

    // ---- Helper ----

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /** Label status untuk tampilan. */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default    => 'Menunggu',
        };
    }

    /**
     * Cek apakah pasangan guardian-student sudah punya permintaan
     * aktif (pending atau approved). Dipakai di komponen Register
     * untuk mencegah duplikat.
     */
    public static function hasPending(int $guardianId, int $studentId): bool
    {
        return self::query()
            ->where('guardian_id', $guardianId)
            ->where('student_id', $studentId)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();
    }
}

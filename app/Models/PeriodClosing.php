<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRD v1.5 F12 — Tutup Buku.
 *
 * Setiap baris = satu periode yang sudah ditutup Bendahara.
 * month: 'YYYY-MM'
 */
class PeriodClosing extends Model
{
    protected $fillable = [
        'academic_year_id',
        'month',
        'closed_by',
        'closed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    // ---- Relations ----

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    // ---- Helpers ----

    /**
     * Apakah periode tertentu sudah ditutup?
     */
    public static function isClosed(int $academicYearId, string $month): bool
    {
        return self::where('academic_year_id', $academicYearId)
            ->where('month', $month)
            ->exists();
    }

    /**
     * Ambil record tutup buku (atau null jika belum tutup).
     */
    public static function findForPeriod(int $academicYearId, string $month): ?self
    {
        return self::where('academic_year_id', $academicYearId)
            ->where('month', $month)
            ->with('closedBy')
            ->first();
    }

    /**
     * Konversi tanggal transaksi ke 'YYYY-MM'.
     */
    public static function monthFrom(string|\DateTimeInterface $date): string
    {
        return \Carbon\Carbon::parse($date)->format('Y-m');
    }
}

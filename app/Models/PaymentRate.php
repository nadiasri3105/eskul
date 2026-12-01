<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_type_id',
        'academic_year_id',
        'entry_year',
        'amount',
        'effective_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'entry_year' => 'integer',
            'amount' => 'decimal:2',
            'effective_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // PRD F07: nominal tarif yang sudah dipakai tagihan tidak boleh diubah.
        static::updating(function (self $rate) {
            if ($rate->isDirty('amount')
                && (float) $rate->getOriginal('amount') !== (float) $rate->amount
                && $rate->isUsedByInvoices()) {
                throw \App\Exceptions\RateLockedException::forRate();
            }
        });
    }

    /**
     * Apakah tarif ini sudah dirujuk tagihan yang telah terbit.
     */
    public function isUsedByInvoices(): bool
    {
        return $this->invoices()->exists();
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'student_id',
        'payment_type_id',
        'academic_year_id',
        'payment_rate_id',
        'period',
        'amount',
        'due_date',
        'paid_amount',
        'remaining_amount',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(PaymentType::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(PaymentRate::class, 'payment_rate_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class)->where('status', 'verified');
    }

    // Scopes
    public function scopeUnpaid(Builder $q): Builder
    {
        return $q->whereIn('status', ['unpaid', 'partial', 'overdue']);
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->whereIn('status', ['unpaid', 'partial'])
            ->where('due_date', '<', now()->toDateString());
    }

    public function scopePaid(Builder $q): Builder
    {
        return $q->where('status', 'paid');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'unpaid' => 'Belum Bayar',
            'partial' => 'Sebagian',
            'paid' => 'Lunas',
            'overdue' => 'Terlambat',
            default => ucfirst($this->status),
        };
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}

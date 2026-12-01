<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(PaymentRate::class, 'payment_type_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'payment_type_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

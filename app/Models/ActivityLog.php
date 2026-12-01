<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'activity',
        'subject_type',
        'subject_id',
        'description',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeRecent(Builder $q, int $limit = 100): Builder
    {
        return $q->latest()->limit($limit);
    }

    // subject is stored as a short class name string (not full morph) for portability
    public function getSubjectLabelAttribute(): string
    {
        return $this->subject_type ? $this->subject_type.'#'.$this->subject_id : '-';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'nis',
        'name',
        'gender',
        'class_id',
        'academic_year_id',
        'entry_year',
        'category',
        'status',
        'address',
        'phone',
    ];

    protected function casts(): array
    {
        return [
            'gender' => 'string',
            'entry_year' => 'integer',
            'category' => 'string',
            'status' => 'string',
        ];
    }

    /** Label tampilan kategori untuk UI. */
    public function categoryLabel(): string
    {
        return match ($this->category) {
            'beasiswa' => 'Beasiswa',
            default    => 'Reguler',
        };
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->using(GuardianStudent::class)
            ->withPivot(['relationship'])
            ->withTimestamps();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function linkRequests(): HasMany
    {
        return $this->hasMany(GuardianLinkRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function scopeRegular(Builder $query): Builder
    {
        return $query->where('category', 'reguler');
    }

    public function scopeScholarship(Builder $query): Builder
    {
        return $query->where('category', 'beasiswa');
    }

    public function scopeForGuardian(Builder $query, Guardian $guardian): Builder
    {
        return $query->whereHas('guardians', fn ($q) => $q->where('guardians.id', $guardian->id));
    }

    public function genderLabel(): string
    {
        return $this->gender === 'L' ? 'Laki-laki' : 'Perempuan';
    }
}

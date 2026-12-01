<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    public function invoicesCreated(): HasMany
    {
        return $this->hasMany(Invoice::class, 'created_by');
    }

    public function paymentsSubmitted(): HasMany
    {
        return $this->hasMany(Payment::class, 'submitted_by');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(PaymentVerification::class, 'verified_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    // ---- Role helpers ----

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isBendahara(): bool
    {
        return $this->role === Role::Bendahara;
    }

    public function isWali(): bool
    {
        return $this->role === Role::Wali;
    }

    public function isKepalaSekolah(): bool
    {
        return $this->role === Role::KepalaSekolah;
    }

    public function isStaff(): bool
    {
        return $this->isBendahara() || $this->isKepalaSekolah();
    }
}

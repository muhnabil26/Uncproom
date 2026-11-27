<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'phone', 'identity_number', 'is_active', 'nim', 'fakultas', 'program_studi', 'konsentrasi', 'is_verified', 'has_password', 'must_change_password', 'failed_login_attempts', 'rejection_reason', 'approved_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function assignedLabs(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'lab_assignments')->withTimestamps();
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'has_password' => 'boolean',
            'must_change_password' => 'boolean',
            'failed_login_attempts' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Check if user has a specific role or any of the given roles.
     *
     * @param  string|int|array  $roles  Single role slug, int ID, or array of role slugs
     */
    public function hasRole(string|int|array $roles): bool
    {
        if (is_string($roles)) {
            return $this->role?->slug === $roles;
        }

        if (is_array($roles)) {
            return $this->role !== null && in_array($this->role->slug, $roles, true);
        }

        if (is_int($roles)) {
            return $this->role?->id === $roles;
        }

        return false;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function canManageLab(Room $room): bool
    {
        if ($this->hasRole(['admin'])) {
            return true;
        }

        return false;
    }

    public function getIsMahasiswaAttribute(): bool
    {
        return $this->hasRole('mahasiswa');
    }

    public function registrationStatus(): string
    {
        if (! $this->is_active) {
            return 'suspended';
        }
        if ($this->is_verified === null) {
            return 'not_registered';
        }
        if ($this->is_verified === false) {
            return 'rejected';
        }
        if (! $this->has_password) {
            return 'verified_pending_login';
        }

        return 'active';
    }

    public function isAuthenticatedAccount(): bool
    {
        return $this->is_active && $this->is_verified === true && $this->has_password === true;
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('is_verified')->where('is_verified', true);
    }

    public function scopePendingVerification($query)
    {
        return $query
            ->whereNull('is_verified')
            ->whereHas('role', fn ($q) => $q->where('slug', 'mahasiswa'));
    }

    public function scopeRejected($query)
    {
        return $query
            ->where('is_verified', false)
            ->whereHas('role', fn ($q) => $q->where('slug', 'mahasiswa'));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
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

    /** @var array<int, int>|null */
    private ?array $assignedLabIdsCache = null;

    private ?bool $hasLabAssignmentsCache = null;

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function assignedLabs(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'lab_assignments')->withTimestamps();
    }

    public function validAssignedLabs(): BelongsToMany
    {
        return $this->assignedLabs()->where('rooms.type', Room::TYPE_LABORATORIUM);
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

    public function scopeReviewersForRoom(Builder $query, Room $room): Builder
    {
        $query->whereHas('role', fn (Builder $role) => $role->where('slug', 'admin'));

        if ($room->type !== Room::TYPE_LABORATORIUM) {
            return $query->whereDoesntHave('assignedLabs');
        }

        return $query->where(function (Builder $sub) use ($room): void {
            $sub->whereDoesntHave('assignedLabs')
                ->orWhereHas('assignedLabs', fn (Builder $labs) => $labs->where('rooms.id', $room->id));
        });
    }

    public function scopeAssignableMaintenanceStaff(Builder $query, Room $room): Builder
    {
        return $query->active()->reviewersForRoom($room);
    }

    public function canManageLab(Room $room): bool
    {
        if (! $this->hasRole('admin')) {
            return false;
        }

        if ($this->isGlobalAdmin()) {
            return true;
        }

        if ($room->type !== Room::TYPE_LABORATORIUM) {
            return false;
        }

        return in_array($room->id, $this->assignedLabIds(), true);
    }

    public function canManageRoomId(int $roomId): bool
    {
        if (! $this->hasRole('admin')) {
            return false;
        }

        if ($this->isGlobalAdmin()) {
            return true;
        }

        return in_array($roomId, $this->assignedLabIds(), true);
    }

    /**
     * Admin tanpa penugasan laboratorium berperan sebagai admin global.
     * Admin dengan penugasan lab adalah petugas lab yang aksesnya
     * dibatasi pada lab yang ditugaskan.
     */
    public function isGlobalAdmin(): bool
    {
        return $this->hasRole('admin') && ! $this->hasLabAssignments();
    }

    public function isLabOfficer(): bool
    {
        return $this->hasRole('admin') && $this->hasLabAssignments();
    }

    public function hasLabAssignments(): bool
    {
        if ($this->hasLabAssignmentsCache === null) {
            $this->hasLabAssignmentsCache = $this->assignedLabs()->exists();
        }

        return $this->hasLabAssignmentsCache;
    }

    /**
     * ID ruangan/lab yang ditugaskan ke pengguna. Di-cache per instance agar
     * pengecekan policy per baris tidak menimbulkan query berulang.
     *
     * @return array<int, int>
     */
    public function assignedLabIds(): array
    {
        if ($this->assignedLabIdsCache === null) {
            $this->assignedLabIdsCache = $this->validAssignedLabs()
                ->pluck('rooms.id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        return $this->assignedLabIdsCache;
    }

    /**
     * Apakah pengguna berwenang memproses (approve/reject) reservasi pada
     * ruangan tertentu. Admin global boleh semua ruangan; petugas lab hanya
     * ruangan/lab yang ditugaskan kepadanya.
     */
    public function canProcessReservationForRoom(int $roomId): bool
    {
        return $this->canManageRoomId($roomId);
    }

    public function forgetAssignedLabIdsCache(): void
    {
        $this->assignedLabIdsCache = null;
        $this->hasLabAssignmentsCache = null;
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

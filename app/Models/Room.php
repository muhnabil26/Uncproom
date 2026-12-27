<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    public const TYPE_RUANGAN = 'ruangan';

    public const TYPE_LABORATORIUM = 'laboratorium';

    protected $fillable = ['building_id', 'code', 'name', 'type', 'capacity', 'floor', 'description', 'photo', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'capacity' => 'integer',
            'floor' => 'integer',
        ];
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? asset('storage/rooms/'.$value) : null,
        );
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_room');
    }

    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lab_assignments')->withTimestamps();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeType($query, ?string $type)
    {
        if ($type && in_array($type, [self::TYPE_RUANGAN, self::TYPE_LABORATORIUM], true)) {
            return $query->where('type', $type);
        }

        return $query;
    }

    public function scopeBuilding($query, $buildingId)
    {
        if ($buildingId) {
            return $query->where('building_id', $buildingId);
        }

        return $query;
    }

    public function scopeSearch($query, ?string $q)
    {
        if (! $q) {
            return $query;
        }

        return $query->where('name', 'like', "%{$q}%")
            ->orWhere('code', 'like', "%{$q}%")
            ->orWhereHas('building', function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%");
            });
    }

    /**
     * Check if room has any overlapping reservation or schedule in a given time slot.
     */
    public static function hasConflict(int $roomId, string $date, string $startTime, string $endTime, ?int $excludeId = null): bool
    {
        // Locked reservation check (uses DB transaction when called inside one)
        $hasReserved = Reservation::where('room_id', $roomId)
            ->whereDate('reservation_date', $date)
            ->whereNotIn('status', ['cancelled', 'expired', 'rejected'])
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists();

        if ($hasReserved) {
            return true;
        }

        // Active schedule overlap check
        $dayMap = [
            'Monday' => 'senin', 'Tuesday' => 'selasa', 'Wednesday' => 'rabu',
            'Thursday' => 'kamis', 'Friday' => 'jumat', 'Saturday' => 'sabtu',
        ];
        $mappedDay = $dayMap[Carbon::parse($date)->isoFormat('dddd')] ?? '';

        if ($mappedDay === '') {
            return false;
        }

        return Schedule::where('room_id', $roomId)
            ->where('day', $mappedDay)
            ->where('is_active', true)
            ->where('effective_start_date', '<=', $date)
            ->where('effective_end_date', '>=', $date)
            ->whereRaw('? < end_time AND ? > start_time', [$startTime, $endTime])
            ->exists();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'subject_name',
        'lecturer_id',
        'lecturer_name',
        'day',
        'start_time',
        'end_time',
        'effective_start_date',
        'effective_end_date',
        'semester',
        'academic_year',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'effective_start_date' => 'date',
            'effective_end_date' => 'date',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRoom($query, $roomId)
    {
        return $query->where('room_id', $roomId);
    }

    public function scopeDay($query, ?string $day)
    {
        if ($day) {
            return $query->where('day', $day);
        }

        return $query;
    }

    public function scopeSearch($query, ?string $q)
    {
        if (! $q) {
            return $query;
        }

        return $query->where(function ($q2) use ($q) {
            $q2->where('subject_name', 'like', "%{$q}%")
                ->orWhere('lecturer_name', 'like', "%{$q}%");
        });
    }
}

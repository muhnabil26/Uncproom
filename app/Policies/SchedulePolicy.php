<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Schedule $schedule): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('admin');
    }

    public function update(User $user, Schedule $schedule): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        if ($user->assignedLabs()->where('rooms.id', $schedule->room_id)->exists()) {
            return true;
        }

        return false;
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $user->hasRole('admin') ||
            $user->assignedLabs()->where('rooms.id', $schedule->room_id)->exists();
    }
}

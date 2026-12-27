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
        return $user->canManageRoomId($schedule->room_id);
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $user->canManageRoomId($schedule->room_id);
    }
}

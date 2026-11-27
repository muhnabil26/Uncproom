<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->id === $reservation->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Approve / reject / cancel */
    public function update(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        if ($user->assignedLabs()->where('rooms.id', $reservation->room_id)->exists()) {
            return true;
        }

        // Owner can cancel own reservation
        return $user->id === $reservation->user_id;
    }

    public function delete(User $user, Reservation $reservation): bool
    {
        return $this->update($user, $reservation);
    }
}

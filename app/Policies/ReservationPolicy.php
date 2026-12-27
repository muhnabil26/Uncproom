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

    /**
     * Detail reservasi hanya boleh dilihat oleh pemilik, admin global, atau
     * petugas lab yang ditugaskan pada ruangan reservasi tersebut.
     */
    public function view(User $user, Reservation $reservation): bool
    {
        if ($user->id === $reservation->user_id) {
            return true;
        }

        return $user->canProcessReservationForRoom($reservation->room_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Approve / reject oleh admin global atau petugas lab yang berwenang. */
    public function approve(User $user, Reservation $reservation): bool
    {
        return $user->canProcessReservationForRoom($reservation->room_id);
    }

    /** Cancel oleh pemilik, approve/reject oleh petugas yang berwenang. */
    public function update(User $user, Reservation $reservation): bool
    {
        return $this->approve($user, $reservation)
            || $user->id === $reservation->user_id;
    }

    /** Hapus permanen hanya untuk admin global / petugas lab berwenang. */
    public function delete(User $user, Reservation $reservation): bool
    {
        return $this->approve($user, $reservation);
    }
}

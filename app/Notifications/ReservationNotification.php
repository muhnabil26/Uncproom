<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReservationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Reservation $reservation,
        public string $actionType,
        public string $title,
        public string $message,
        public ?string $actorName = null,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reservation_id' => $this->reservation->id,
            'room_name' => $this->reservation->room?->name ?? 'Ruangan',
            'action_type' => $this->actionType,
            'title' => $this->title,
            'message' => $this->message,
            'actor_name' => $this->actorName,
            'status' => $this->reservation->status,
            'reservation_date' => $this->reservation->reservation_date?->format('Y-m-d'),
        ];
    }
}

<?php

namespace App\Notifications;

use App\Models\MaintenanceReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MaintenanceReportNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public MaintenanceReport $report,
        public string $actionType,
        public string $title,
        public string $message,
        public ?string $actorName = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'maintenance_report_id' => $this->report->id,
            'report_number' => $this->report->report_number,
            'room_name' => $this->report->room?->name ?? 'Ruangan',
            'action_type' => $this->actionType,
            'title' => $this->title,
            'message' => $this->message,
            'actor_name' => $this->actorName,
            'status' => $this->report->status,
        ];
    }
}

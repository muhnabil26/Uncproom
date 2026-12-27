<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'maintenance_report_id',
        'type',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(MaintenanceReport::class, 'maintenance_report_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): ?string
    {
        if (empty($this->file_path) || empty($this->maintenance_report_id)) {
            return null;
        }

        // Protected delivery route: authorization is enforced server-side
        // via MaintenanceReportPolicy::view. Direct /storage/ URLs for
        // pre-existing files remain a documented residual risk.
        return route('maintenance-reports.attachments.show', [
            'maintenance_report' => $this->maintenance_report_id,
            'attachment' => $this->id,
        ]);
    }
}

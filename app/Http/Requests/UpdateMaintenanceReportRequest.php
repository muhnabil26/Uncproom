<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('maintenance_report');

        if ($this->user()?->hasRole('admin')) {
            return true;
        }

        if ($this->user()?->canManageLab($report->room)) {
            return $report->status !== 'completed';
        }

        return false;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'in:pending_verification,verified,being_inspected,awaiting_repair,being_repaired,completed,rejected',
            ],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'rejection_reason' => ['nullable', 'string', 'required_if:status,rejected'],
            'resolution_notes' => ['nullable', 'string', 'required_if:status,completed'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'documentation_photos' => ['nullable', 'array'],
            'documentation_photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi ketika laporan ditolak.',
            'resolution_notes.required_if' => 'Catatan hasil penanganan wajib diisi ketika laporan diselesaikan.',
        ];
    }
}

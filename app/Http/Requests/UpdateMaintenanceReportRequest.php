<?php

namespace App\Http\Requests;

use App\Models\MaintenanceReport;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('maintenance_report');

        if ($report instanceof MaintenanceReport) {
            return (bool) $this->user()?->can('update', $report);
        }

        return false;
    }

    public function rules(): array
    {
        $report = $this->route('maintenance_report');
        $room = $report instanceof MaintenanceReport ? $report->room : null;

        return [
            'status' => [
                'required',
                'in:pending_verification,verified,being_inspected,awaiting_repair,being_repaired,completed,rejected',
            ],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'assigned_to' => [
                'nullable',
                'integer',
                'exists:users,id',
                function (string $attribute, mixed $value, Closure $fail) use ($room): void {
                    if ($value === null || $value === '' || $room === null) {
                        return;
                    }

                    $assignee = User::find($value);

                    if ($assignee === null || ! $assignee->hasRole('admin')) {
                        $fail('Petugas penanggung jawab harus berupa admin.');

                        return;
                    }

                    if (! $assignee->canManageLab($room)) {
                        $fail('Petugas penanggung jawab tidak berwenang untuk ruangan laporan ini.');
                    }
                },
            ],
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
            'assigned_to.exists' => 'Petugas penanggung jawab tidak ditemukan.',
        ];
    }
}

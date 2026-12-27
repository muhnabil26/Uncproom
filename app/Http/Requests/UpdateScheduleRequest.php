<?php

namespace App\Http\Requests;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schedule = $this->route('schedule');

        return $schedule instanceof Schedule
            && ($this->user()?->can('update', $schedule) ?? false);
    }

    public function rules(): array
    {
        $schedule = $this->route('schedule');

        return [
            'room_id' => ['required', 'exists:rooms,id'],
            'subject_name' => ['required', 'string', 'max:255'],
            'lecturer_id' => ['nullable', 'exists:users,id'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
            'day' => ['required', Rule::in(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'effective_start_date' => ['required', 'date'],
            'effective_end_date' => ['required', 'date', 'after_or_equal:effective_start_date'],
            'semester' => ['required', 'string', 'max:50'],
            'academic_year' => ['required', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

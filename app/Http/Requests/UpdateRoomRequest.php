<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof Room
            && ($this->user()?->can('update', $room) ?? false);
    }

    public function rules(): array
    {
        $room = $this->route('room');

        return [
            'building_id' => ['required', 'exists:buildings,id'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('rooms', 'code')
                    ->where('building_id', $this->input('building_id', $room?->building_id))
                    ->ignore($room?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:ruangan,laboratorium'],
            'capacity' => ['required', 'integer', 'min:1'],
            'floor' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp,gif', 'max:2048'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['exists:facilities,id'],
        ];
    }
}

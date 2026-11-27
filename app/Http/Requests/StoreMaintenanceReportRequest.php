<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['mahasiswa', 'dosen']) ?? false;
    }

    public function rules(): array
    {
        return [
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'category_id' => ['required', 'integer', 'exists:maintenance_categories,id'],
            'facility_name' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['required', 'in:low,medium,high'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'room_id.exists' => 'Ruangan yang dipilih tidak valid.',
            'category_id.exists' => 'Kategori kerusakan tidak valid.',
            'photos.*.image' => 'File harus berupa gambar.',
            'photos.*.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}

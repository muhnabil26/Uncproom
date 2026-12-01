<?php

namespace App\Http\Requests;

use App\Models\MasterMahasiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class UpdateMasterMahasiswaStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    /**
     * @return array<string, array<int, string|In>>
     */
    public function rules(): array
    {
        return [
            'status_mahasiswa' => ['required', 'string', Rule::in(MasterMahasiswa::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_mahasiswa.required' => 'Status mahasiswa wajib dipilih.',
            'status_mahasiswa.in' => 'Status mahasiswa tidak dikenal.',
        ];
    }
}

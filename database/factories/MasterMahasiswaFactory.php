<?php

namespace Database\Factories;

use App\Models\MasterMahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MasterMahasiswa>
 */
class MasterMahasiswaFactory extends Factory
{
    protected $model = MasterMahasiswa::class;

    public function definition(): array
    {
        return [
            'nim' => fake()->unique()->numerify('##########'),
            'nama' => null,
            'program_studi' => null,
            'status_mahasiswa' => MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI,
        ];
    }

    public function aktif(array $extra = []): static
    {
        return $this->state(fn (array $attributes): array => array_merge([
            'status_mahasiswa' => MasterMahasiswa::STATUS_AKTIF,
        ], $extra));
    }

    public function tidakAktif(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_mahasiswa' => MasterMahasiswa::STATUS_TIDAK_AKTIF,
        ]);
    }
}

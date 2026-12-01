<?php

namespace Tests;

use App\Models\MasterMahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create a verified mahasiswa account ready to log in.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createApprovedStudent(array $overrides = []): User
    {
        return User::factory()->mahasiswa(array_merge([
            'password' => Hash::make('studentpass123'),
            'must_change_password' => false,
        ], $overrides))->create();
    }

    /**
     * Register NIMs as verified master data so registration can proceed.
     *
     * @param  array<int, string>  $nims
     */
    protected function activateMasterNims(array $nims): void
    {
        foreach ($nims as $nim) {
            MasterMahasiswa::factory()->create([
                'nim' => $nim,
                'status_mahasiswa' => MasterMahasiswa::STATUS_AKTIF,
            ]);
        }
    }

    /**
     * Register every NIM in an inclusive range with the given master status.
     */
    protected function activateMasterNimRange(string $start, string $end): void
    {
        $rows = array_map(static fn (string $nim): array => [
            'nim' => $nim,
            'nama' => null,
            'program_studi' => null,
            'status_mahasiswa' => MasterMahasiswa::STATUS_AKTIF,
            'created_at' => now(),
            'updated_at' => now(),
        ], MasterMahasiswa::nimSequence($start, $end));

        foreach (array_chunk($rows, 500) as $chunk) {
            MasterMahasiswa::query()->insertOrIgnore($chunk);
        }
    }
}

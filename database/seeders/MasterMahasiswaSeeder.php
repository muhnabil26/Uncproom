<?php

namespace Database\Seeders;

use App\Models\MasterMahasiswa;
use Illuminate\Database\Seeder;

/**
 * Mengisi NIM 2404411001 - 2404411270 ke tabel master_mahasiswa.
 *
 * PENTING: nomor hasil generator bukan bukti NIM terdaftar di UNCP. Semua baris
 * berstatus `belum_diverifikasi` sampai dicocokkan dengan data resmi akademik
 * melalui import CSV di dashboard admin.
 */
class MasterMahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        $sequence = MasterMahasiswa::defaultNimSequence();

        foreach (array_chunk($sequence, 500) as $chunk) {
            $rows = array_map(static fn (string $nim): array => [
                'nim' => $nim,
                'nama' => null,
                'program_studi' => null,
                'status_mahasiswa' => MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI,
                'created_at' => now(),
                'updated_at' => now(),
            ], $chunk);

            MasterMahasiswa::query()->insertOrIgnore($rows);
        }
    }
}

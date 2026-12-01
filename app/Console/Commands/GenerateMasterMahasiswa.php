<?php

namespace App\Console\Commands;

use App\Models\MasterMahasiswa;
use Illuminate\Console\Command;

class GenerateMasterMahasiswa extends Command
{
    protected $signature = 'master-mahasiswa:generate
                            {--start= : NIM awal (default 2404411001)}
                            {--end= : NIM akhir (default 2404411270)}
                            {--dry-run : Tampilkan jumlah NIM tanpa menyimpan}';

    protected $description = 'Isi tabel master_mahasiswa dengan NIM berurutan berstatus belum_diverifikasi (bukan bukti NIM terdaftar)';

    public function handle(): int
    {
        $start = (string) ($this->option('start') ?: MasterMahasiswa::NIM_SEQUENCE_START);
        $end = (string) ($this->option('end') ?: MasterMahasiswa::NIM_SEQUENCE_END);

        if (! preg_match('/^\d{10}$/', $start) || ! preg_match('/^\d{10}$/', $end)) {
            $this->error('NIM awal dan akhir wajib 10 digit angka.');

            return self::FAILURE;
        }

        $sequence = MasterMahasiswa::nimSequence($start, $end);

        if ($sequence === []) {
            $this->error('Rentang NIM tidak valid (maksimal 10.001 nomor, awal <= akhir).');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info('NIM yang akan digenerate: '.count($sequence)." ({$sequence[0]} s.d. ".end($sequence).')');

            return self::SUCCESS;
        }

        $inserted = 0;

        foreach (array_chunk($sequence, 500) as $chunk) {
            $rows = array_map(static fn (string $nim): array => [
                'nim' => $nim,
                'nama' => null,
                'program_studi' => null,
                'status_mahasiswa' => MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI,
                'created_at' => now(),
                'updated_at' => now(),
            ], $chunk);

            // insertOrIgnore menjaga proses tetap idempoten: NIM yang sudah ada tidak ditimpa
            // dan status yang sudah diverifikasi tidak kembali ke belum_diverifikasi.
            $inserted += MasterMahasiswa::query()->insertOrIgnore($rows);
        }

        $this->info("NIM baru ditambahkan: {$inserted}. Total baris di master_mahasiswa: ".MasterMahasiswa::count().'.');
        $this->line('Semua NIM baru berstatus belum_diverifikasi. Verifikasi lewat import CSV data resmi akademik.');

        return self::SUCCESS;
    }
}

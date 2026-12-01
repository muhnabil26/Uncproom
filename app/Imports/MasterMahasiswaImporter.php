<?php

namespace App\Imports;

use App\Models\MasterMahasiswa;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Import data resmi akademik (CSV) ke tabel master_mahasiswa.
 *
 * Format kolom (baris header opsional):
 *   nim, nama, program_studi, status_mahasiswa
 *
 * - `nim` wajib 10 digit dan dibaca sebagai string (leading zero dipertahankan).
 * - Baris dengan NIM yang sama di dalam file hanya diproses sekali (baris terakhir menang).
 * - NIM yang sudah ada di database diperbarui, bukan diduplikasi.
 * - Seluruh proses dibungkus satu database transaction.
 */
class MasterMahasiswaImporter
{
    public const HEADER_ALIASES = [
        'nim' => ['nim', 'nim_mahasiswa', 'no_induk'],
        'nama' => ['nama', 'nama_mahasiswa', 'name'],
        'program_studi' => ['program_studi', 'prodi', 'program studi'],
        'status_mahasiswa' => ['status_mahasiswa', 'status', 'status mahasiswa'],
    ];

    /**
     * @return array{inserted: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function import(string $path): array
    {
        $this->assertReadable($path);

        $parsed = $this->parse($path);

        $result = [
            'inserted' => 0,
            'updated' => 0,
            'skipped' => $parsed['skipped'],
            'errors' => $parsed['errors'],
        ];

        if ($parsed['rows'] === []) {
            return $result;
        }

        DB::transaction(function () use ($parsed, &$result): void {
            $nims = array_keys($parsed['rows']);
            $existing = MasterMahasiswa::query()
                ->whereIn('nim', $nims)
                ->pluck('nim')
                ->all();

            $existingLookup = array_flip($existing);

            $inserts = [];
            $updates = [];

            foreach ($parsed['rows'] as $nim => $row) {
                if (isset($existingLookup[$nim])) {
                    $updates[] = $row;

                    continue;
                }

                $inserts[] = $row + [
                    'status_mahasiswa' => MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            foreach (array_chunk($inserts, 500) as $chunk) {
                $inserted = $this->insertChunk($chunk);
                $result['inserted'] += $inserted;
                $result['skipped'] += count($chunk) - $inserted;
            }

            foreach ($updates as $row) {
                $payload = array_filter([
                    'nama' => $row['nama'] ?? null,
                    'program_studi' => $row['program_studi'] ?? null,
                    'status_mahasiswa' => $row['status_mahasiswa'] ?? null,
                ], static fn ($value): bool => $value !== null);

                if ($payload === []) {
                    $result['skipped']++;

                    continue;
                }

                $payload['updated_at'] = now();

                $result['updated'] += MasterMahasiswa::query()
                    ->where('nim', $row['nim'])
                    ->update($payload);
            }
        });

        return $result;
    }

    /**
     * @param  array<int, array<string, mixed>>  $chunk
     */
    private function insertChunk(array $chunk): int
    {
        try {
            return MasterMahasiswa::query()->insertOrIgnore($chunk);
        } catch (UniqueConstraintViolationException) {
            // NIM balapan dengan proses lain: biarkan baris yang sudah ada menang.
            return 0;
        }
    }

    private function assertReadable(string $path): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new \RuntimeException('Berkas CSV tidak dapat dibaca.');
        }
    }

    /**
     * @return array{rows: array<string, array<string, mixed>>, skipped: int, errors: array<int, string>}
     */
    private function parse(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new \RuntimeException('Berkas CSV tidak dapat dibuka.');
        }

        $rows = [];
        $errors = [];
        $skipped = 0;
        $lineNumber = 0;
        $map = null;

        while (($line = fgetcsv($handle, 4096, ',', '"', '\\')) !== false) {
            $lineNumber++;

            if ($line === [null] || $line === []) {
                continue;
            }

            $line[0] = $this->stripBom((string) ($line[0] ?? ''));

            if ($map === null) {
                $candidate = $this->resolveHeader($line);

                if ($candidate !== null) {
                    $map = $candidate;

                    continue;
                }

                $map = ['nim' => 0, 'nama' => 1, 'program_studi' => 2, 'status_mahasiswa' => 3];
            }

            $nim = $this->normalizeNim($line[$map['nim']] ?? null);

            if ($nim === null) {
                if ($this->isBlankRow($line)) {
                    continue;
                }

                $errors[] = "Baris {$lineNumber}: NIM tidak valid (wajib 10 digit angka).";
                $skipped++;

                continue;
            }

            $row = [
                'nim' => $nim,
                'nama' => $this->nullableString($line[$map['nama'] ?? -1] ?? null),
                'program_studi' => $this->nullableString($line[$map['program_studi'] ?? -1] ?? null),
            ];

            $status = $this->nullableString($line[$map['status_mahasiswa'] ?? -1] ?? null);

            if ($status !== null) {
                $status = strtolower($status);

                if (! in_array($status, MasterMahasiswa::STATUSES, true)) {
                    $errors[] = "Baris {$lineNumber}: status '{$status}' tidak dikenal, baris dilewati.";
                    $skipped++;

                    continue;
                }

                $row['status_mahasiswa'] = $status;
            }

            // Duplikat di dalam file: baris terakhir menang, baris sebelumnya dihitung dilewati.
            if (isset($rows[$nim])) {
                $skipped++;
            }

            $rows[$nim] = $row;
        }

        fclose($handle);

        return ['rows' => $rows, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, string|null>  $line
     * @return array<string, int>|null
     */
    private function resolveHeader(array $line): ?array
    {
        $map = [];

        foreach ($line as $index => $cell) {
            $normalized = strtolower(trim((string) $cell));

            if ($normalized === '') {
                continue;
            }

            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array($normalized, $aliases, true)) {
                    $map[$field] = $index;
                }
            }
        }

        return isset($map['nim']) ? $map : null;
    }

    private function normalizeNim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $nim = trim((string) $value);

        if (! preg_match('/^\d{10}$/', $nim)) {
            return null;
        }

        return $nim;
    }

    private function nullableString(mixed $value): ?string
    {
        $string = trim((string) $value);

        return $string === '' ? null : mb_substr($string, 0, 255);
    }

    private function stripBom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }

    /**
     * @param  array<int, string|null>  $line
     */
    private function isBlankRow(array $line): bool
    {
        foreach ($line as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}

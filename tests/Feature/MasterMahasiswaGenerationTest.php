<?php

namespace Tests\Feature;

use App\Models\MasterMahasiswa;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterMahasiswaGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sequence_generator_returns_270_nim(): void
    {
        $sequence = MasterMahasiswa::defaultNimSequence();

        $this->assertCount(270, $sequence);
        $this->assertSame('2404411001', $sequence[0]);
        $this->assertSame('2404411270', $sequence[269]);
        $this->assertSame($sequence, array_values(array_unique($sequence)), 'Generator tidak boleh menghasilkan NIM duplikat');
    }

    public function test_sequence_generator_keeps_nim_as_strings(): void
    {
        $sequence = MasterMahasiswa::defaultNimSequence();

        foreach ($sequence as $nim) {
            $this->assertIsString($nim);
            $this->assertMatchesRegularExpression('/^\d{10}$/', $nim);
        }

        $this->assertSame('2404411001', MasterMahasiswa::nimSequence('2404411001', '2404411001')[0]);
    }

    public function test_sequence_generator_rejects_reversed_range(): void
    {
        $this->assertSame([], MasterMahasiswa::nimSequence('2404411270', '2404411001'));
    }

    public function test_generate_command_creates_all_270_rows_as_unverified(): void
    {
        $this->artisan('master-mahasiswa:generate')->assertExitCode(0);

        $this->assertSame(270, MasterMahasiswa::count());
        $this->assertSame(270, MasterMahasiswa::where('status_mahasiswa', MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI)->count());
        $this->assertSame(0, MasterMahasiswa::where('status_mahasiswa', MasterMahasiswa::STATUS_AKTIF)->count());

        $first = MasterMahasiswa::where('nim', '2404411001')->firstOrFail();
        $this->assertNull($first->nama);
        $this->assertNull($first->program_studi);
        $this->assertSame(MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI, $first->status_mahasiswa);

        $this->assertTrue(MasterMahasiswa::where('nim', '2404411270')->exists());
    }

    public function test_generate_command_is_idempotent_and_preserves_verified_status(): void
    {
        $this->artisan('master-mahasiswa:generate')->assertExitCode(0);

        MasterMahasiswa::where('nim', '2404411001')->update(['status_mahasiswa' => MasterMahasiswa::STATUS_AKTIF]);

        $this->artisan('master-mahasiswa:generate')->assertExitCode(0);

        $this->assertSame(270, MasterMahasiswa::count(), 'NIM duplikat tidak boleh ditambahkan ulang');
        $this->assertSame(
            MasterMahasiswa::STATUS_AKTIF,
            MasterMahasiswa::where('nim', '2404411001')->value('status_mahasiswa'),
            'Status yang sudah diverifikasi tidak boleh kembali ke belum_diverifikasi'
        );
    }

    public function test_generate_command_dry_run_writes_nothing(): void
    {
        $this->artisan('master-mahasiswa:generate', ['--dry-run' => true])->assertExitCode(0);

        $this->assertSame(0, MasterMahasiswa::count());
    }

    public function test_nim_column_is_unique(): void
    {
        MasterMahasiswa::factory()->create(['nim' => '2404411001']);

        $this->expectException(UniqueConstraintViolationException::class);

        MasterMahasiswa::factory()->create(['nim' => '2404411001']);
    }

    public function test_default_status_is_belum_diverifikasi(): void
    {
        $row = MasterMahasiswa::factory()->create(['nim' => '2404411099']);

        $this->assertSame('belum_diverifikasi', $row->fresh()->status_mahasiswa);
        $this->assertFalse($row->isAktif());
    }
}

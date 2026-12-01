<?php

namespace Tests\Feature;

use App\Imports\MasterMahasiswaImporter;
use App\Models\MasterMahasiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterMahasiswaImportTest extends TestCase
{
    use RefreshDatabase;

    private string $csvPath;

    protected function tearDown(): void
    {
        if (isset($this->csvPath) && is_file($this->csvPath)) {
            @unlink($this->csvPath);
        }

        parent::tearDown();
    }

    private function writeCsv(string $contents): string
    {
        $this->csvPath = tempnam(sys_get_temp_dir(), 'master-nim-').'.csv';
        file_put_contents($this->csvPath, $contents);

        return $this->csvPath;
    }

    public function test_import_inserts_new_nim_with_identity(): void
    {
        $path = $this->writeCsv("nim,nama,program_studi,status_mahasiswa\n2404411001,Budi Santoso,Informatika,aktif\n");

        $result = (new MasterMahasiswaImporter)->import($path);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(0, $result['updated']);

        $row = MasterMahasiswa::where('nim', '2404411001')->firstOrFail();
        $this->assertSame('Budi Santoso', $row->nama);
        $this->assertSame('Informatika', $row->program_studi);
        $this->assertSame(MasterMahasiswa::STATUS_AKTIF, $row->status_mahasiswa);
        $this->assertIsString($row->nim);
    }

    public function test_import_updates_existing_row_instead_of_duplicating(): void
    {
        MasterMahasiswa::factory()->create(['nim' => '2404411002']);

        $path = $this->writeCsv("nim,nama,program_studi,status_mahasiswa\n2404411002,Siti Aminah,Matematika,aktif\n");

        $result = (new MasterMahasiswaImporter)->import($path);

        $this->assertSame(1, MasterMahasiswa::count(), 'Import tidak boleh menduplikasi NIM');
        $this->assertSame(0, $result['inserted']);
        $this->assertSame(1, $result['updated']);

        $row = MasterMahasiswa::where('nim', '2404411002')->firstOrFail();
        $this->assertSame('Siti Aminah', $row->nama);
        $this->assertSame(MasterMahasiswa::STATUS_AKTIF, $row->status_mahasiswa);
    }

    public function test_import_deduplicates_repeated_nim_inside_csv(): void
    {
        $path = $this->writeCsv(
            "nim,nama,program_studi,status_mahasiswa\n"
            ."2404411003,First Name,Matematika,aktif\n"
            ."2404411003,Last Name,Matematika,aktif\n"
        );

        $result = (new MasterMahasiswaImporter)->import($path);

        $this->assertSame(1, MasterMahasiswa::count());
        $this->assertSame(1, $result['inserted']);
        $this->assertSame('Last Name', MasterMahasiswa::where('nim', '2404411003')->value('nama'));
    }

    public function test_import_preserves_existing_status_when_csv_status_blank(): void
    {
        MasterMahasiswa::factory()->aktif()->create(['nim' => '2404411004']);

        $path = $this->writeCsv("nim,nama,program_studi\n2404411004,Verified Student,Informatika\n");

        (new MasterMahasiswaImporter)->import($path);

        $row = MasterMahasiswa::where('nim', '2404411004')->firstOrFail();
        $this->assertSame(MasterMahasiswa::STATUS_AKTIF, $row->status_mahasiswa);
        $this->assertSame('Verified Student', $row->nama);
    }

    public function test_import_skips_invalid_nim_and_reports_error(): void
    {
        $path = $this->writeCsv("nim,nama,program_studi,status_mahasiswa\n12345,Short Nim,Matematika,aktif\n2404411005,Valid Nim,Matematika,aktif\n");

        $result = (new MasterMahasiswaImporter)->import($path);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(1, $result['skipped']);
        $this->assertNotEmpty($result['errors']);
        $this->assertTrue(MasterMahasiswa::where('nim', '2404411005')->exists());
    }

    public function test_import_skips_unknown_status(): void
    {
        $path = $this->writeCsv("nim,nama,program_studi,status_mahasiswa\n2404411006,Unknown Status,Matematika,aktif_sekali\n");

        $result = (new MasterMahasiswaImporter)->import($path);

        $this->assertSame(0, $result['inserted']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, MasterMahasiswa::count());
    }

    public function test_import_without_header_row_still_reads_columns(): void
    {
        $path = $this->writeCsv("2404411007,No Header Row,Informatika,aktif\n");

        $result = (new MasterMahasiswaImporter)->import($path);

        $this->assertSame(1, $result['inserted']);
        $row = MasterMahasiswa::where('nim', '2404411007')->firstOrFail();
        $this->assertSame('No Header Row', $row->nama);
        $this->assertSame(MasterMahasiswa::STATUS_AKTIF, $row->status_mahasiswa);
    }

    public function test_import_wraps_rows_in_transaction(): void
    {
        $path = $this->writeCsv(
            "nim,nama,program_studi,status_mahasiswa\n"
            ."2404411008,A Student,Informatika,aktif\n"
            ."2404411009,B Student,Informatika,aktif\n"
        );

        (new MasterMahasiswaImporter)->import($path);

        $this->assertSame(2, MasterMahasiswa::count());
        $this->assertSame(2, MasterMahasiswa::where('status_mahasiswa', MasterMahasiswa::STATUS_AKTIF)->count());
    }
}

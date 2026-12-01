<?php

namespace Tests\Feature;

use App\Models\MasterMahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasterMahasiswaAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'adminuncp@gmail.com')->firstOrFail();
    }

    // ── authorization ──────────────────────────────────────────────────────

    public function test_guest_cannot_view_master_page(): void
    {
        $this->get(route('admin.master-mahasiswa.index'))
            ->assertRedirect(route('login'));
    }

    public function test_dosen_cannot_view_master_page(): void
    {
        $dosen = User::where('email', 'dosenuncp@gmail.com')->firstOrFail();

        $this->actingAs($dosen)
            ->get(route('admin.master-mahasiswa.index'))
            ->assertForbidden();
    }

    public function test_mahasiswa_cannot_view_master_page(): void
    {
        $student = $this->createApprovedStudent(['nim' => '9999000500']);

        $this->actingAs($student)
            ->get(route('admin.master-mahasiswa.index'))
            ->assertForbidden();
    }

    public function test_mahasiswa_cannot_update_status(): void
    {
        $row = MasterMahasiswa::factory()->create(['nim' => '2404411001']);
        $student = $this->createApprovedStudent(['nim' => '9999000501']);

        $this->actingAs($student)
            ->put(route('admin.master-mahasiswa.update-status', $row), ['status_mahasiswa' => 'aktif'])
            ->assertForbidden();

        $this->assertSame(MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI, $row->fresh()->status_mahasiswa);
    }

    public function test_mahasiswa_cannot_import_csv(): void
    {
        $student = $this->createApprovedStudent(['nim' => '9999000502']);

        $this->actingAs($student)
            ->post(route('admin.master-mahasiswa.import'), [
                'file' => UploadedFile::fake()->createWithContent('nim.csv', "nim,nama\n2404411001,Test\n"),
            ])
            ->assertForbidden();

        $this->assertSame(0, MasterMahasiswa::where('nim', '2404411001')->count());
    }

    // ── index ──────────────────────────────────────────────────────────────

    public function test_admin_sees_counts_and_rows(): void
    {
        MasterMahasiswa::factory()->create(['nim' => '2404411001']);
        MasterMahasiswa::factory()->create(['nim' => '2404411002']);
        MasterMahasiswa::factory()->aktif()->create(['nim' => '2404411003']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.master-mahasiswa.index'));

        $response->assertOk();
        $response->assertSee('2404411001');
        $response->assertSee('2404411002');
        $response->assertSee('2404411003');
        $response->assertViewHas('total', 3);
        $response->assertViewHas('belumDiverifikasi', 2);
        $response->assertViewHas('aktif', 1);
    }

    public function test_admin_can_search_by_nim(): void
    {
        MasterMahasiswa::factory()->create(['nim' => '2404411001']);
        MasterMahasiswa::factory()->create(['nim' => '2404411002']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.master-mahasiswa.index', ['search' => '2404411002']));

        $response->assertOk();
        $response->assertSee('2404411002');
        $response->assertDontSee('2404411001');
    }

    public function test_admin_can_filter_by_status(): void
    {
        MasterMahasiswa::factory()->create(['nim' => '2404411004']);
        MasterMahasiswa::factory()->aktif()->create(['nim' => '2404411005']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.master-mahasiswa.index', ['status' => 'aktif']));

        $response->assertOk();
        $response->assertSee('2404411005');
        $response->assertDontSee('2404411004');
    }

    // ── status update ──────────────────────────────────────────────────────

    public function test_admin_can_update_status_to_active(): void
    {
        $row = MasterMahasiswa::factory()->create(['nim' => '2404411006']);

        $this->actingAs($this->admin())
            ->put(route('admin.master-mahasiswa.update-status', $row), ['status_mahasiswa' => 'aktif'])
            ->assertRedirect();

        $this->assertSame(MasterMahasiswa::STATUS_AKTIF, $row->fresh()->status_mahasiswa);
    }

    public function test_status_update_rejects_unknown_status(): void
    {
        $row = MasterMahasiswa::factory()->create(['nim' => '2404411007']);

        $this->actingAs($this->admin())
            ->put(route('admin.master-mahasiswa.update-status', $row), ['status_mahasiswa' => 'lulus'])
            ->assertSessionHasErrors('status_mahasiswa');

        $this->assertSame(MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI, $row->fresh()->status_mahasiswa);
    }

    // ── CSV import via HTTP ────────────────────────────────────────────────

    public function test_admin_can_import_csv_via_dashboard(): void
    {
        $csv = "nim,nama,program_studi,status_mahasiswa\n2404411001,Budi,Informatika,aktif\n2404411002,Siti,Matematika,aktif\n";

        $response = $this->actingAs($this->admin())
            ->post(route('admin.master-mahasiswa.import'), [
                'file' => UploadedFile::fake()->createWithContent('data-resmi.csv', $csv),
            ]);

        $response->assertRedirect(route('admin.master-mahasiswa.index'));
        $response->assertSessionHas('import_result');

        $this->assertSame(2, MasterMahasiswa::count());
        $this->assertSame(2, MasterMahasiswa::where('status_mahasiswa', MasterMahasiswa::STATUS_AKTIF)->count());
    }

    public function test_import_requires_a_file(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.master-mahasiswa.import'), [])
            ->assertSessionHasErrors('file');
    }

    public function test_import_rejects_non_csv_file(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.master-mahasiswa.import'), [
                'file' => UploadedFile::fake()->create('data.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, MasterMahasiswa::count());
    }

    public function test_import_is_idempotent_over_http(): void
    {
        $csv = "nim,nama,program_studi,status_mahasiswa\n2404411001,Budi,Informatika,aktif\n";

        $this->actingAs($this->admin())->post(route('admin.master-mahasiswa.import'), [
            'file' => UploadedFile::fake()->createWithContent('one.csv', $csv),
        ]);

        $this->actingAs($this->admin())->post(route('admin.master-mahasiswa.import'), [
            'file' => UploadedFile::fake()->createWithContent('two.csv', $csv),
        ]);

        $this->assertSame(1, MasterMahasiswa::where('nim', '2404411001')->count());
    }
}

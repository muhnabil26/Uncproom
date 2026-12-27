<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Facility;
use App\Models\MaintenanceCategory;
use App\Models\MasterMahasiswa;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationStage2GlobalOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeGlobalAdmin(): User
    {
        return User::factory()->globalAdmin()->create();
    }

    private function makeLabOfficer(): User
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $user = $this->makeGlobalAdmin();
        $user->assignedLabs()->attach($lab->id);

        return $user;
    }

    private function makeUserWithRole(string $roleSlug, bool $attachLab = false): User
    {
        $user = User::factory()->create([
            'role_id' => Role::where('slug', $roleSlug)->firstOrFail()->id,
            'is_active' => true,
            'is_verified' => true,
            'must_change_password' => false,
        ]);

        if ($attachLab) {
            $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
            $user->assignedLabs()->attach($lab->id);
        }

        return $user;
    }

    private function makePendingStudent(): User
    {
        return User::factory()->mahasiswa()->pending()->create([
            'nim' => '9999000777',
            'is_verified' => null,
        ]);
    }

    public function test_stage2_routes_have_global_admin_middleware(): void
    {
        // Buildings/Facilities mutation routes stay global-admin only; their
        // read routes (index/show) were reopened to authenticated users by
        // the Stage 2 read-access correction.
        $routeNames = [
            'buildings.create', 'buildings.store',
            'buildings.edit', 'buildings.update', 'buildings.destroy',
            'facilities.create', 'facilities.store',
            'facilities.edit', 'facilities.update', 'facilities.destroy',
            'maintenance-categories.index', 'maintenance-categories.create',
            'maintenance-categories.store', 'maintenance-categories.edit',
            'maintenance-categories.update', 'maintenance-categories.destroy',
            'admin.master-mahasiswa.index', 'admin.master-mahasiswa.import',
            'admin.master-mahasiswa.update-status',
            'admin.student-verifications.index', 'admin.student-verifications.approve',
            'admin.student-verifications.reject',
        ];
        $readRouteNames = [
            'buildings.index', 'buildings.show', 'facilities.index',
        ];

        foreach ($routeNames as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");
            $middleware = implode(',', $route->gatherMiddleware());
            $this->assertStringContainsString('global.admin', $middleware, "Route {$name} belum memakai middleware global.admin.");
        }

        foreach ($readRouteNames as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");
            $middleware = implode(',', $route->gatherMiddleware());
            $this->assertStringContainsString('auth', $middleware, "Route {$name} harus tetap memakai middleware auth.");
            $this->assertStringNotContainsString('global.admin', $middleware, "Route {$name} tidak boleh memakai middleware global.admin setelah koreksi akses baca.");
            $this->assertStringNotContainsString('role:admin', $middleware, "Route {$name} tidak boleh memakai middleware role:admin setelah koreksi akses baca.");
        }
    }

    public function test_global_admin_can_access_all_stage2_modules(): void
    {
        $admin = $this->makeGlobalAdmin();
        $building = Building::factory()->create();
        $facility = Facility::factory()->create();
        $category = MaintenanceCategory::factory()->create();
        $student = $this->makePendingStudent();

        $this->actingAs($admin)->get(route('buildings.index'))->assertOk();
        $this->actingAs($admin)->get(route('buildings.create'))->assertOk();
        $this->actingAs($admin)->get(route('buildings.show', $building))->assertOk();
        $this->actingAs($admin)->get(route('buildings.edit', $building))->assertOk();

        $this->actingAs($admin)->get(route('facilities.index'))->assertOk();
        $this->actingAs($admin)->get(route('facilities.create'))->assertOk();
        $this->actingAs($admin)->get(route('facilities.edit', $facility))->assertOk();

        $this->actingAs($admin)->get(route('maintenance-categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('maintenance-categories.create'))->assertOk();
        $this->actingAs($admin)->get(route('maintenance-categories.edit', $category))->assertOk();

        $this->actingAs($admin)->get(route('admin.master-mahasiswa.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.student-verifications.index'))->assertOk();

        // Mutasi tetap berfungsi untuk admin global.
        $this->actingAs($admin)->post(route('admin.student-verifications.approve', $student))->assertRedirect();
        $this->assertTrue($student->fresh()->is_verified === true);
    }

    public function test_lab_officer_dosen_and_mahasiswa_are_forbidden_from_stage2_mutations_and_remaining_modules(): void
    {
        $building = Building::factory()->create(['code' => 'STG2A', 'name' => 'Gedung Stage 2']);
        $facility = Facility::factory()->create(['name' => 'Fasilitas Stage 2']);
        $category = MaintenanceCategory::factory()->create(['name' => 'Kategori Stage 2']);
        $master = MasterMahasiswa::factory()->create(['nim' => '2404411777']);
        $student = $this->makePendingStudent();

        $actors = [
            'lab officer' => $this->makeLabOfficer(),
            'dosen' => $this->makeUserWithRole('dosen'),
            'mahasiswa' => $this->makeUserWithRole('mahasiswa'),
        ];

        foreach ($actors as $actor) {
            // Read routes reopened by the Stage 2 read-access correction.
            $this->actingAs($actor)->get(route('buildings.index'))->assertOk();
            $this->actingAs($actor)->get(route('buildings.show', $building))->assertOk();
            $this->actingAs($actor)->get(route('facilities.index'))->assertOk();

            $this->actingAs($actor)->get(route('buildings.create'))->assertForbidden();
            $this->actingAs($actor)->get(route('buildings.edit', $building))->assertForbidden();
            $this->actingAs($actor)->post(route('buildings.store'), [
                'code' => 'STG2X', 'name' => 'Tidak Boleh',
            ])->assertForbidden();
            $this->actingAs($actor)->put(route('buildings.update', $building), [
                'code' => 'STG2A', 'name' => 'Diubah Paksa',
            ])->assertForbidden();
            $this->actingAs($actor)->delete(route('buildings.destroy', $building))->assertForbidden();

            $this->actingAs($actor)->get(route('facilities.create'))->assertForbidden();
            $this->actingAs($actor)->get(route('facilities.edit', $facility))->assertForbidden();
            $this->actingAs($actor)->post(route('facilities.store'), [
                'name' => 'Fasilitas Paksa',
            ])->assertForbidden();
            $this->actingAs($actor)->put(route('facilities.update', $facility), [
                'name' => 'Diubah Paksa',
            ])->assertForbidden();
            $this->actingAs($actor)->delete(route('facilities.destroy', $facility))->assertForbidden();

            $this->actingAs($actor)->get(route('maintenance-categories.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('maintenance-categories.create'))->assertForbidden();
            $this->actingAs($actor)->get(route('maintenance-categories.edit', $category))->assertForbidden();
            $this->actingAs($actor)->post(route('maintenance-categories.store'), [
                'name' => 'Kategori Paksa',
            ])->assertForbidden();
            $this->actingAs($actor)->put(route('maintenance-categories.update', $category), [
                'name' => 'Diubah Paksa',
            ])->assertForbidden();
            $this->actingAs($actor)->delete(route('maintenance-categories.destroy', $category))->assertForbidden();

            $this->actingAs($actor)->get(route('admin.master-mahasiswa.index'))->assertForbidden();
            $this->actingAs($actor)->put(route('admin.master-mahasiswa.update-status', $master), [
                'status_mahasiswa' => 'aktif',
            ])->assertForbidden();
            $this->actingAs($actor)->post(route('admin.master-mahasiswa.import'), [
                'file' => UploadedFile::fake()->createWithContent('paksa.csv', "nim,nama\n2404411888,Paksa\n"),
            ])->assertForbidden();

            $this->actingAs($actor)->get(route('admin.student-verifications.index'))->assertForbidden();
            $this->actingAs($actor)->post(route('admin.student-verifications.approve', $student))->assertForbidden();
            $this->actingAs($actor)->post(route('admin.student-verifications.reject', $student), [
                'reason' => 'Paksa',
            ])->assertForbidden();
        }

        $this->assertDatabaseMissing('buildings', ['code' => 'STG2X']);
        $this->assertSame('Gedung Stage 2', $building->fresh()->name);
        $this->assertDatabaseMissing('facilities', ['name' => 'Fasilitas Paksa']);
        $this->assertSame('Fasilitas Stage 2', $facility->fresh()->name);
        $this->assertDatabaseMissing('maintenance_categories', ['name' => 'Kategori Paksa']);
        $this->assertSame('Kategori Stage 2', $category->fresh()->name);
        $this->assertSame(MasterMahasiswa::STATUS_BELUM_DIVERIFIKASI, $master->fresh()->status_mahasiswa);
        $this->assertSame(0, MasterMahasiswa::where('nim', '2404411888')->count());
        $this->assertNull($student->fresh()->is_verified);
    }

    public function test_non_admin_with_fake_lab_assignment_still_forbidden(): void
    {
        $category = MaintenanceCategory::factory()->create();

        foreach (['dosen', 'mahasiswa'] as $role) {
            $user = $this->makeUserWithRole($role, attachLab: true);

            $this->actingAs($user)->get(route('maintenance-categories.index'))->assertForbidden();
            // Building read stays open after the correction; mutation stays closed.
            $this->actingAs($user)->get(route('buildings.index'))->assertOk();
            $this->actingAs($user)->post(route('facilities.store'), ['name' => 'Paksa Pivot'])->assertForbidden();
            $this->assertFalse($user->can('create', new Building));
            $this->assertFalse($user->can('create', new Facility));
        }

        $this->assertDatabaseHas('maintenance_categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('facilities', ['name' => 'Paksa Pivot']);
    }

    public function test_ajax_json_requests_are_also_forbidden_for_lab_officer(): void
    {
        $officer = $this->makeLabOfficer();
        $student = $this->makePendingStudent();

        $this->actingAs($officer)->getJson(route('buildings.index'))->assertOk();
        $this->actingAs($officer)->postJson(route('facilities.store'), ['name' => 'AJAX Paksa'])->assertForbidden();
        $this->actingAs($officer)->postJson(route('admin.student-verifications.approve', $student))->assertForbidden();
        $this->actingAs($officer)->postJson(route('admin.student-verifications.reject', $student), ['reason' => 'AJAX'])->assertForbidden();

        $this->assertDatabaseMissing('facilities', ['name' => 'AJAX Paksa']);
        $this->assertNull($student->fresh()->is_verified);
    }

    public function test_building_and_facility_policies_allow_authenticated_read_but_require_global_admin_for_mutations(): void
    {
        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer();
        $building = Building::factory()->create();
        $facility = Facility::factory()->create();

        $this->assertTrue($global->can('viewAny', Building::class));
        $this->assertTrue($global->can('create', new Building));
        $this->assertTrue($global->can('create', new Facility));
        // Read reopened to any authenticated user by the correction.
        $this->assertTrue($officer->can('viewAny', Building::class));
        $this->assertTrue($officer->can('view', $building));
        $this->assertTrue($officer->can('viewAny', Facility::class));
        $this->assertTrue($officer->can('view', $facility));
        // Mutations remain global-admin only.
        $this->assertFalse($officer->can('create', new Building));
        $this->assertFalse($officer->can('update', $building));
        $this->assertFalse($officer->can('delete', $building));
        $this->assertFalse($officer->can('create', new Facility));
        $this->assertFalse($officer->can('update', $facility));
        $this->assertFalse($officer->can('delete', $facility));
    }

    public function test_navigation_hides_global_only_menus_from_lab_officer(): void
    {
        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer();

        $globalResponse = $this->actingAs($global)->get(route('dashboard'));
        $globalResponse->assertOk();
        $globalResponse->assertSee('/buildings', false);
        $globalResponse->assertSee('/facilities', false);
        $globalResponse->assertSee('/maintenance-categories', false);
        $globalResponse->assertSee('/admin/master-mahasiswa', false);
        $globalResponse->assertSee('/admin/student-verifications', false);

        $officerResponse = $this->actingAs($officer)->get(route('dashboard'));
        $officerResponse->assertOk();
        // Building/Facility menus are read-accessible again after the
        // correction; the remaining global-only menus stay hidden.
        $officerResponse->assertSee('/buildings', false);
        $officerResponse->assertSee('/facilities', false);
        $officerResponse->assertDontSee('/maintenance-categories', false);
        $officerResponse->assertDontSee('/admin/master-mahasiswa', false);
        $officerResponse->assertDontSee('/admin/student-verifications', false);
    }

    public function test_room_create_page_only_links_to_facility_create_for_global_admin(): void
    {
        Facility::query()->delete();

        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer();

        $this->actingAs($global)
            ->get(route('rooms.create'))
            ->assertOk()
            ->assertSee(route('facilities.create'), false);

        // Stage 3: room creation is global-admin only, so a lab officer
        // cannot open the room create page at all.
        $this->actingAs($officer)
            ->get(route('rooms.create'))
            ->assertForbidden();
    }
}

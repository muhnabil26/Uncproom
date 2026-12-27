<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationStage2ReadAccessTest extends TestCase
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

    private function makeUserWithRole(string $roleSlug): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $roleSlug)->firstOrFail()->id,
            'is_active' => true,
            'is_verified' => true,
            'must_change_password' => false,
        ]);
    }

    public function test_global_admin_can_read_and_manage_buildings_and_facilities(): void
    {
        $admin = $this->makeGlobalAdmin();
        $building = Building::factory()->create(['code' => 'REA01', 'name' => 'Gedung Baca Global']);
        $facility = Facility::factory()->create(['name' => 'Fasilitas Baca Global']);

        $this->actingAs($admin)->get(route('buildings.index'))->assertOk();
        $this->actingAs($admin)->get(route('buildings.show', $building))->assertOk();
        $this->actingAs($admin)->get(route('facilities.index'))->assertOk();
        $this->actingAs($admin)->get(route('buildings.create'))->assertOk();
        $this->actingAs($admin)->get(route('buildings.edit', $building))->assertOk();
        $this->actingAs($admin)->get(route('facilities.create'))->assertOk();
        $this->actingAs($admin)->get(route('facilities.edit', $facility))->assertOk();

        $this->actingAs($admin)->post(route('buildings.store'), [
            'code' => 'REA02', 'name' => 'Gedung Baru Global',
        ])->assertRedirect(route('buildings.index'));
        $this->actingAs($admin)->put(route('buildings.update', $building), [
            'code' => 'REA01', 'name' => 'Gedung Diubah Global',
        ])->assertRedirect(route('buildings.index'));
        $this->actingAs($admin)->post(route('facilities.store'), [
            'name' => 'Fasilitas Baru Global',
        ])->assertRedirect(route('facilities.index'));
        $this->actingAs($admin)->put(route('facilities.update', $facility), [
            'name' => 'Fasilitas Diubah Global',
        ])->assertRedirect(route('facilities.index'));

        $this->assertDatabaseHas('buildings', ['code' => 'REA02']);
        $this->assertSame('Gedung Diubah Global', $building->fresh()->name);
        $this->assertDatabaseHas('facilities', ['name' => 'Fasilitas Baru Global']);
        $this->assertSame('Fasilitas Diubah Global', $facility->fresh()->name);
    }

    public function test_authenticated_non_global_users_can_read_but_not_manage_buildings_and_facilities(): void
    {
        $building = Building::factory()->create(['code' => 'REA10', 'name' => 'Gedung Baca Umum']);
        $facility = Facility::factory()->create(['name' => 'Fasilitas Baca Umum']);

        $actors = [
            'lab officer' => $this->makeLabOfficer(),
            'dosen' => $this->makeUserWithRole('dosen'),
            'mahasiswa' => $this->makeUserWithRole('mahasiswa'),
        ];

        foreach ($actors as $actor) {
            $buildingIndex = $this->actingAs($actor)->get(route('buildings.index'));
            $buildingIndex->assertOk()->assertViewIs('buildings.index');
            $buildingIndex->assertDontSee(route('buildings.create'), false);
            $buildingIndex->assertDontSee(route('buildings.edit', $building), false);
            $buildingIndex->assertDontSeeText('Tambah Gedung');
            $buildingIndex->assertDontSeeText('Hapus');

            $buildingShow = $this->actingAs($actor)->get(route('buildings.show', $building));
            $buildingShow->assertOk()->assertViewIs('buildings.show');
            $buildingShow->assertDontSee(route('buildings.edit', $building), false);
            $buildingShow->assertDontSeeText('Hapus');

            $facilityIndex = $this->actingAs($actor)->get(route('facilities.index'));
            $facilityIndex->assertOk()->assertViewIs('facilities.index');
            $facilityIndex->assertDontSee(route('facilities.create'), false);
            $facilityIndex->assertDontSee(route('facilities.edit', $facility), false);
            $facilityIndex->assertDontSeeText('Tambah Fasilitas');
            $facilityIndex->assertDontSeeText('Hapus');

            $this->actingAs($actor)->get(route('buildings.create'))->assertForbidden();
            $this->actingAs($actor)->get(route('buildings.edit', $building))->assertForbidden();
            $this->actingAs($actor)->post(route('buildings.store'), [
                'code' => 'REA99', 'name' => 'Tidak Boleh',
            ])->assertForbidden();
            $this->actingAs($actor)->put(route('buildings.update', $building), [
                'code' => 'REA10', 'name' => 'Diubah Paksa',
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

            $this->actingAs($actor)->postJson(route('facilities.store'), [
                'name' => 'Fasilitas AJAX',
            ])->assertForbidden();
        }

        $this->assertDatabaseMissing('buildings', ['code' => 'REA99']);
        $this->assertSame('Gedung Baca Umum', $building->fresh()->name);
        $this->assertDatabaseMissing('facilities', ['name' => 'Fasilitas Paksa']);
        $this->assertDatabaseMissing('facilities', ['name' => 'Fasilitas AJAX']);
        $this->assertSame('Fasilitas Baca Umum', $facility->fresh()->name);
    }

    public function test_guest_cannot_access_building_or_facility_read_endpoints(): void
    {
        $building = Building::factory()->create();

        $this->get(route('buildings.index'))->assertRedirect(route('login'));
        $this->get(route('buildings.show', $building))->assertRedirect(route('login'));
        $this->get(route('facilities.index'))->assertRedirect(route('login'));
        $this->get(route('buildings.create'))->assertRedirect(route('login'));
        $this->getJson(route('buildings.index'))->assertUnauthorized();
    }

    public function test_building_and_facility_read_policies_allow_any_authenticated_user(): void
    {
        $building = Building::factory()->create();
        $facility = Facility::factory()->create();

        $actors = [
            $this->makeGlobalAdmin(),
            $this->makeLabOfficer(),
            $this->makeUserWithRole('dosen'),
            $this->makeUserWithRole('mahasiswa'),
        ];

        foreach ($actors as $actor) {
            $this->assertTrue($actor->can('viewAny', Building::class));
            $this->assertTrue($actor->can('view', $building));
            $this->assertTrue($actor->can('viewAny', Facility::class));
            $this->assertTrue($actor->can('view', $facility));
        }

        $this->assertTrue($actors[0]->can('create', new Building));
        $this->assertTrue($actors[0]->can('create', new Facility));

        foreach (array_slice($actors, 1) as $actor) {
            $this->assertFalse($actor->can('create', new Building));
            $this->assertFalse($actor->can('update', $building));
            $this->assertFalse($actor->can('delete', $building));
            $this->assertFalse($actor->can('create', new Facility));
            $this->assertFalse($actor->can('update', $facility));
            $this->assertFalse($actor->can('delete', $facility));
        }
    }

    public function test_missing_building_model_binding_returns_not_found_for_authenticated_reader(): void
    {
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        $this->actingAs($mahasiswa)->get(route('buildings.show', 999999))->assertNotFound();
    }

    public function test_direct_read_urls_work_for_dosen_and_mahasiswa_navigation(): void
    {
        $dosen = $this->makeUserWithRole('dosen');
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        foreach ([$dosen, $mahasiswa] as $actor) {
            $this->actingAs($actor)->get('/buildings')->assertOk();
            $this->actingAs($actor)->get(route('facilities.index'))->assertOk();
        }
    }
}

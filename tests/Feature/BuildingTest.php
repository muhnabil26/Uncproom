<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuildingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeAdmin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    private function makeMahasiswa(): User
    {
        return User::factory()->state(['role_id' => 3])->create();
    }

    // ── guest redirects ───────────────────────────────────────────────────
    public function test_guest_redirected_from_buildings_index(): void
    {
        $this->get(route('buildings.index'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_redirected_from_buildings_create(): void
    {
        $this->get(route('buildings.create'))
            ->assertRedirect(route('login'));
    }

    // ── listing ───────────────────────────────────────────────────────────
    public function test_admin_can_list_buildings(): void
    {
        Building::factory()->count(5)->create();
        $user = $this->makeAdmin();

        $response = $this->actingAs($user)->get(route('buildings.index'));

        $response->assertOk()
            ->assertViewIs('buildings.index')
            ->assertViewHas('buildings');
    }

    public function test_buildings_index_supports_search(): void
    {
        Building::factory()->create(['name' => 'Gedung Utara']);
        Building::factory()->create(['name' => 'Gedung Selatan']);
        $user = $this->makeAdmin();

        $response = $this->actingAs($user)->get(route('buildings.index', ['search' => 'Utara']));

        $response->assertOk();
        $buildings = $response->viewData('buildings');
        $this->assertEquals(1, $buildings->total());
    }

    public function test_buildings_index_filters_by_status(): void
    {
        Building::factory()->create(['is_active' => true]);
        Building::factory()->create(['is_active' => false]);
        $user = $this->makeAdmin();

        $response = $this->actingAs($user)->get(route('buildings.index', ['filter' => 'aktif']));

        $response->assertOk();
        $buildings = $response->viewData('buildings');
        $this->assertEquals(1, $buildings->total());
    }

    // ── create ────────────────────────────────────────────────────────────
    public function test_admin_can_create_building(): void
    {
        $user = $this->makeAdmin();

        $data = [
            'code' => 'GED99',
            'name' => 'Gedung Baru',
            'location' => 'Lantai 1',
            'description' => 'Deskripsi gedung baru',
            'is_active' => 1,
        ];

        $this->actingAs($user)
            ->post(route('buildings.store'), $data)
            ->assertRedirect(route('buildings.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('buildings', ['code' => 'GED99']);
    }

    public function test_create_building_rejects_duplicate_code(): void
    {
        Building::factory()->create(['code' => 'GEDXX']);
        $user = $this->makeAdmin();

        $data = [
            'code' => 'GEDXX',
            'name' => 'Duplikat',
        ];

        $this->actingAs($user)
            ->post(route('buildings.store'), $data)
            ->assertSessionHasErrors('code');
    }

    public function test_create_building_requires_code_and_name(): void
    {
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->post(route('buildings.store'), [])
            ->assertSessionHasErrors(['code', 'name']);
    }

    public function test_non_admin_cannot_access_building_create(): void
    {
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->get(route('buildings.create'))
            ->assertStatus(403);
    }

    // ── read ──────────────────────────────────────────────────────────────
    public function test_any_logged_in_user_can_view_building_detail(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->get(route('buildings.show', $building))
            ->assertOk()
            ->assertViewIs('buildings.show');
    }

    // ── update ────────────────────────────────────────────────────────────
    public function test_admin_can_update_building(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'code' => $building->code,
            'name' => 'Nama Diperbarui',
            'location' => null,
            'description' => null,
            'is_active' => 0,
        ];

        $this->actingAs($user)
            ->put(route('buildings.update', $building), $data)
            ->assertRedirect(route('buildings.index'))
            ->assertSessionHas('success');

        $building->refresh();
        $this->assertFalse($building->is_active);
        $this->assertSame('Nama Diperbarui', $building->name);
    }

    public function test_update_keeps_same_code_without_uniqueness_error(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeAdmin();

        $data = ['code' => $building->code, 'name' => $building->name];

        $this->actingAs($user)
            ->put(route('buildings.update', $building), $data)
            ->assertRedirect(route('buildings.index'));
    }

    public function test_non_admin_cannot_update_building(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->get(route('buildings.edit', $building))
            ->assertStatus(403);
    }

    // ── delete ────────────────────────────────────────────────────────────
    public function test_admin_can_delete_building_without_rooms(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->delete(route('buildings.destroy', $building))
            ->assertRedirect(route('buildings.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($building);
    }

    public function test_building_with_rooms_cannot_be_deleted(): void
    {
        $building = Building::factory()->hasRooms(3)->create();
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->delete(route('buildings.destroy', $building))
            ->assertSessionHasErrors('destroy');

        $this->assertNotNull(Building::find($building->id));
    }

    public function test_non_admin_cannot_delete_building(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->delete(route('buildings.destroy', $building))
            ->assertStatus(403);
    }
}

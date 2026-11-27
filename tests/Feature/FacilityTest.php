<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityTest extends TestCase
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

    // ── guest ─────────────────────────────────────────────────────────────
    public function test_guest_redirected_from_facilities_index(): void
    {
        $this->get(route('facilities.index'))->assertRedirect(route('login'));
    }

    // ── listing (any auth user) ──────────────────────────────────────────
    public function test_any_authenticated_user_can_list_facilities(): void
    {
        Facility::factory()->count(5)->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('facilities.index'))
            ->assertOk()
            ->assertViewIs('facilities.index');
    }

    public function test_facilities_index_supports_search(): void
    {
        Facility::factory()->create(['name' => 'Proyektor Epson']);
        Facility::factory()->create(['name' => 'AC Split']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('facilities.index', ['search' => 'Proyektor']));

        $response->assertOk();
        $this->assertEquals(1, $response->viewData('facilities')->total());
    }

    public function test_facilities_index_filters_by_status(): void
    {
        Facility::factory()->create(['is_active' => true]);
        Facility::factory()->create(['is_active' => false]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('facilities.index', ['filter' => 'nonaktif']));

        $response->assertOk();
        $this->assertEquals(1, $response->viewData('facilities')->total());
    }

    // ── create ────────────────────────────────────────────────────────────
    public function test_admin_can_create_facility(): void
    {
        $user = $this->makeAdmin();

        $data = [
            'name' => 'Proyektor Baru',
            'category' => 'IT',
            'description' => 'Proyektor proyektor',
            'is_active' => 1,
        ];

        $this->actingAs($user)
            ->post(route('facilities.store'), $data)
            ->assertRedirect(route('facilities.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('facilities', ['name' => 'Proyektor Baru']);
    }

    public function test_create_facility_requires_name(): void
    {
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->post(route('facilities.store'), [])
            ->assertSessionHasErrors('name');
    }

    public function test_non_admin_cannot_create_facility(): void
    {
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->get(route('facilities.create'))
            ->assertStatus(403);
    }

    // ── update ────────────────────────────────────────────────────────────
    public function test_admin_can_update_facility(): void
    {
        $facility = Facility::factory()->create();
        $user = $this->makeAdmin();

        $data = ['name' => 'Nama Diperbarui', 'category' => null, 'description' => null, 'is_active' => 0];

        $this->actingAs($user)
            ->put(route('facilities.update', $facility), $data)
            ->assertRedirect(route('facilities.index'))
            ->assertSessionHas('success');

        $facility->refresh();
        $this->assertSame('Nama Diperbarui', $facility->name);
        $this->assertFalse($facility->is_active);
    }

    public function test_non_admin_cannot_update_facility(): void
    {
        $facility = Facility::factory()->create();
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->get(route('facilities.edit', $facility))
            ->assertStatus(403);
    }

    // ── delete ────────────────────────────────────────────────────────────
    public function test_admin_can_delete_facility(): void
    {
        $facility = Facility::factory()->create();
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->delete(route('facilities.destroy', $facility))
            ->assertRedirect(route('facilities.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($facility);
    }

    public function test_delete_facility_detaches_rooms(): void
    {
        $facility = Facility::factory()->create();
        $room = Room::factory()->create();
        $facility->rooms()->attach($room);

        $this->assertDatabaseHas('facility_room', ['facility_id' => $facility->id, 'room_id' => $room->id]);

        $user = $this->makeAdmin();
        $this->actingAs($user)
            ->delete(route('facilities.destroy', $facility));

        $this->assertDatabaseMissing('facility_room', ['facility_id' => $facility->id]);
    }

    public function test_non_admin_cannot_delete_facility(): void
    {
        $facility = Facility::factory()->create();
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->delete(route('facilities.destroy', $facility))
            ->assertStatus(403);
    }
}

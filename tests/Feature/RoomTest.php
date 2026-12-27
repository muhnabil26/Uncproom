<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeAdmin(): User
    {
        return User::factory()->globalAdmin()->create();
    }

    private function makePetugasLab(User $user): User
    {
        return $user->load('assignedLabs');
    }

    // ── guest ─────────────────────────────────────────────────────────────
    public function test_guest_redirected_from_rooms_index(): void
    {
        $this->get(route('rooms.index'))->assertRedirect(route('login'));
    }

    public function test_guest_cannot_create_room(): void
    {
        $this->get(route('rooms.create'))->assertRedirect(route('login'));
    }

    // ── listing (any auth user) ──────────────────────────────────────────
    public function test_any_authenticated_user_can_list_rooms(): void
    {
        Room::factory()->count(5)->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('rooms.index'))
            ->assertOk()
            ->assertViewIs('rooms.index');
    }

    public function test_rooms_index_supports_search(): void
    {
        Room::factory()->create(['name' => 'Lab Kimia']);
        Room::factory()->create(['name' => 'Kelas Matematika']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('rooms.index', ['search' => 'Kimia']));

        $response->assertOk();
        $this->assertEquals(1, $response->viewData('rooms')->total());
    }

    public function test_rooms_index_filters_by_type(): void
    {
        Room::factory()->count(3)->create(['type' => 'ruangan']);
        Room::factory()->count(2)->create(['type' => 'laboratorium']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('rooms.index', ['type' => 'laboratorium']));

        $response->assertOk();
        $this->assertEquals(2, $response->viewData('rooms')->total());
    }

    public function test_rooms_index_filters_by_building(): void
    {
        $b1 = Building::factory()->create();
        $b2 = Building::factory()->create();
        Room::factory()->count(2)->for($b1)->create();
        Room::factory()->count(2)->for($b2)->create();
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('rooms.index', ['building' => $b1->id]));

        $response->assertOk();
        $this->assertEquals(2, $response->viewData('rooms')->total());
    }

    // ── create ────────────────────────────────────────────────────────────
    public function test_admin_can_create_room(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'building_id' => $building->id,
            'code' => 'R999',
            'name' => 'Ruangan Uji',
            'type' => 'ruangan',
            'capacity' => 40,
            'floor' => 2,
            'description' => 'Test room',
        ];

        $this->actingAs($user)
            ->post(route('rooms.store'), $data)
            ->assertRedirect(route('rooms.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('rooms', ['code' => 'R999']);
    }

    public function test_admin_can_create_room_with_photo(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('room.jpg', 800, 600)->size(500); // 500KB
        $building = Building::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'building_id' => $building->id,
            'code' => 'RP1',
            'name' => 'Room With Photo',
            'type' => 'ruangan',
            'capacity' => 30,
            'floor' => 1,
            'photo' => $file,
        ];

        $this->actingAs($user)
            ->post(route('rooms.store'), $data)
            ->assertSessionHas('success');

        $room = Room::where('code', 'RP1')->first();
        $this->assertNotNull($room);
        Storage::disk('public')->assertExists("rooms/{$room->photo}");
    }

    public function test_create_room_rejects_invalid_capacity(): void
    {
        $building = Building::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'building_id' => $building->id,
            'code' => 'RX1',
            'name' => 'Bad Room',
            'type' => 'ruangan',
            'capacity' => 0,
            'floor' => 1,
        ];

        $this->actingAs($user)
            ->post(route('rooms.store'), $data)
            ->assertSessionHasErrors('capacity');
    }

    public function test_create_room_requires_valid_building(): void
    {
        $user = $this->makeAdmin();

        $data = [
            'building_id' => 99999,
            'code' => 'RX2',
            'name' => 'No Building',
            'type' => 'ruangan',
            'capacity' => 10,
            'floor' => 1,
        ];

        $this->actingAs($user)
            ->post(route('rooms.store'), $data)
            ->assertSessionHasErrors('building_id');
    }

    public function test_create_room_rejects_bad_photo_mime(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $building = Building::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'building_id' => $building->id,
            'code' => 'RX3',
            'name' => 'Bad Photo',
            'type' => 'ruangan',
            'capacity' => 10,
            'floor' => 1,
            'photo' => $file,
        ];

        $this->actingAs($user)
            ->post(route('rooms.store'), $data)
            ->assertSessionHasErrors('photo');
    }

    public function test_duplicate_room_code_within_same_building_rejected(): void
    {
        $building = Building::factory()->create();
        Room::factory()->create(['building_id' => $building->id, 'code' => 'RDUP']);
        $user = $this->makeAdmin();

        $data = [
            'building_id' => $building->id,
            'code' => 'RDUP',
            'name' => 'Dup Room',
            'type' => 'ruangan',
            'capacity' => 10,
            'floor' => 1,
        ];

        $this->actingAs($user)
            ->post(route('rooms.store'), $data)
            ->assertSessionHasErrors('code');
    }

    public function test_non_admin_cannot_create_room(): void
    {
        $user = User::factory()->state(['role_id' => 3])->create();

        $this->actingAs($user)
            ->get(route('rooms.create'))
            ->assertStatus(403);
    }

    // ── read ──────────────────────────────────────────────────────────────
    public function test_any_authenticated_user_can_view_room_detail(): void
    {
        $room = Room::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('rooms.show', $room))
            ->assertOk()
            ->assertViewIs('rooms.show');
    }

    // ── update ────────────────────────────────────────────────────────────
    public function test_admin_can_update_room(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'building_id' => $room->building_id,
            'code' => $room->code,
            'name' => 'Updated Name',
            'type' => 'laboratorium',
            'capacity' => 50,
            'floor' => 3,
        ];

        $this->actingAs($user)
            ->put(route('rooms.update', $room), $data)
            ->assertRedirect(route('rooms.index'))
            ->assertSessionHas('success');

        $room->refresh();
        $this->assertSame('Updated Name', $room->name);
        $this->assertSame('laboratorium', $room->type);
    }

    public function test_admin_can_replace_room_photo(): void
    {
        Storage::fake('public');
        $oldFile = UploadedFile::fake()->image('old.jpg')->size(200);
        $newFile = UploadedFile::fake()->image('new.jpg')->size(300);

        $room = Room::factory()->create(['photo' => 'old.jpg']);
        Storage::disk('public')->put("rooms/{$room->photo}", 'old content');

        $user = $this->makeAdmin();

        $data = [
            'building_id' => $room->building_id,
            'code' => $room->code,
            'name' => $room->name,
            'type' => $room->type,
            'capacity' => $room->capacity,
            'floor' => $room->floor,
            'photo' => $newFile,
        ];

        $this->actingAs($user)
            ->put(route('rooms.update', $room), $data)
            ->assertSessionHas('success');

        $room->refresh();
        $this->assertNotSame('old.jpg', $room->photo);
        Storage::disk('public')->assertMissing('rooms/old.jpg');
        Storage::disk('public')->assertExists("rooms/{$room->photo}");
    }

    // ── delete ────────────────────────────────────────────────────────────
    public function test_admin_can_delete_room(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->delete(route('rooms.destroy', $room))
            ->assertRedirect(route('rooms.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($room);
    }

    public function test_delete_room_removes_photo_file(): void
    {
        Storage::fake('public');
        $room = Room::factory()->create(['photo' => 'some-photo.jpg']);
        Storage::disk('public')->put("rooms/{$room->photo}", 'img content');

        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->delete(route('rooms.destroy', $room));

        Storage::disk('public')->assertMissing("rooms/{$room->photo}");
    }

    // ── admin assignment rules ──────────────────────────────────────
    public function test_admin_can_manage_assigned_lab(): void
    {
        $petugas = User::factory()->state(['role_id' => 1])->create(); // admin
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($lab);

        $this->assertTrue($petugas->canManageLab($lab));
    }

    public function test_student_cannot_manage_unassigned_lab(): void
    {
        $student = User::factory()->state(['role_id' => 3])->create();
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);

        $this->assertFalse($student->canManageLab($otherLab));
    }

    public function test_admin_can_manage_any_lab(): void
    {
        $admin = User::factory()->state(['role_id' => 1])->create();
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);

        $this->assertTrue($admin->canManageLab($otherLab));
    }

    public function test_petugas_lab_can_edit_assigned_room(): void
    {
        $petugas = User::factory()->state(['role_id' => 1])->create();
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($lab);

        $data = [
            'building_id' => $lab->building_id,
            'code' => $lab->code,
            'name' => 'Edited Lab',
            'type' => 'laboratorium',
            'capacity' => 35,
            'floor' => 1,
        ];

        $this->actingAs($petugas)
            ->get(route('rooms.edit', $lab))
            ->assertOk();

        $this->actingAs($petugas)
            ->put(route('rooms.update', $lab), $data)
            ->assertRedirect(route('rooms.index'));

        $lab->refresh();
        $this->assertSame('Edited Lab', $lab->name);
    }

    public function test_student_cannot_edit_unassigned_room(): void
    {
        $student = User::factory()->state(['role_id' => 3])->create();
        $unassignedRoom = Room::factory()->create();

        $this->actingAs($student)
            ->get(route('rooms.edit', $unassignedRoom))
            ->assertStatus(403);
    }

    public function test_admin_can_edit_any_room(): void
    {
        $admin = User::factory()->state(['role_id' => 1])->create();
        $room = Room::factory()->create();

        $this->actingAs($admin)
            ->get(route('rooms.edit', $room))
            ->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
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

    private function makePetugasLab(): User
    {
        return User::factory()->state(['role_id' => 1])->create();
    }

    private function makeDosen(): User
    {
        return User::factory()->state(['role_id' => 2])->create();
    }

    private function makeMahasiswa(): User
    {
        return User::factory()->state(['role_id' => 3])->create();
    }

    // ── guest ─────────────────────────────────────────────────────────────
    public function test_guest_redirected_from_schedules(): void
    {
        $this->get(route('schedules.index'))->assertRedirect(route('login'));
    }

    // ── listing ───────────────────────────────────────────────────────────
    public function test_any_authenticated_user_can_list_schedules(): void
    {
        Schedule::factory()->count(5)->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('schedules.index'))
            ->assertOk()
            ->assertViewIs('schedules.index');
    }

    public function test_schedule_search_works(): void
    {
        Schedule::factory()->create(['subject_name' => 'Algoritma']);
        Schedule::factory()->create(['subject_name' => 'Basis Data']);
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('schedules.index', ['search' => 'Algoritma']));

        $response->assertOk();
        $this->assertEquals(1, $response->viewData('schedules')->total());
    }

    // ── create ────────────────────────────────────────────────────────────
    public function test_admin_can_create_schedule(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'room_id' => $room->id,
            'subject_name' => 'Algoritma Pemrograman',
            'lecturer_name' => 'Dr. Ahmad',
            'day' => 'senin',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'effective_start_date' => '2025-09-01',
            'effective_end_date' => '2025-12-31',
            'semester' => 'ganjil 2025/2026',
            'academic_year' => '2025/2026',
            'is_active' => 1,
        ];

        $this->actingAs($user)
            ->post(route('schedules.store'), $data)
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('schedules', ['subject_name' => 'Algoritma Pemrograman']);
    }

    public function test_create_rejects_end_before_start(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'room_id' => $room->id,
            'subject_name' => 'Test',
            'day' => 'senin',
            'start_time' => '10:00',
            'end_time' => '08:00',
            'effective_start_date' => '2025-09-01',
            'effective_end_date' => '2025-12-31',
            'semester' => 'ganjil 2025/2026',
            'academic_year' => '2025/2026',
        ];

        $this->actingAs($user)
            ->post(route('schedules.store'), $data)
            ->assertSessionHasErrors('end_time');
    }

    public function test_create_rejects_overlapping_schedule_same_room_day(): void
    {
        $room = Room::factory()->create();
        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'senin',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'effective_start_date' => '2025-09-01',
            'effective_end_date' => '2025-12-31',
            'is_active' => true,
        ]);
        $user = $this->makeAdmin();

        $data = [
            'room_id' => $room->id,
            'subject_name' => 'Tabrakan',
            'day' => 'senin',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'effective_start_date' => '2025-09-01',
            'effective_end_date' => '2025-12-31',
            'semester' => 'ganjil 2025/2026',
            'academic_year' => '2025/2026',
        ];

        $response = $this->actingAs($user)
            ->post(route('schedules.store'), $data);
        // Either time conflict or a general validation error
        $response->assertSessionHasErrors(['time']);
    }

    public function test_non_admin_cannot_create_schedule(): void
    {
        $user = $this->makeDosen();
        $this->actingAs($user)
            ->get(route('schedules.create'))
            ->assertStatus(403);
    }

    // ── read ──────────────────────────────────────────────────────────────
    public function test_any_auth_user_can_view_schedule_detail(): void
    {
        $schedule = Schedule::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('schedules.show', $schedule))
            ->assertOk()
            ->assertViewIs('schedules.show');
    }

    // ── update ────────────────────────────────────────────────────────────
    public function test_admin_can_update_schedule(): void
    {
        $schedule = Schedule::factory()->create();
        $user = $this->makeAdmin();

        $data = [
            'room_id' => $schedule->room_id,
            'subject_name' => 'Updated Name',
            'lecturer_name' => null,
            'day' => $schedule->day,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'effective_start_date' => $schedule->effective_start_date->format('Y-m-d'),
            'effective_end_date' => $schedule->effective_end_date->format('Y-m-d'),
            'semester' => $schedule->semester,
            'academic_year' => $schedule->academic_year,
            'is_active' => 0,
        ];

        $this->actingAs($user)
            ->put(route('schedules.update', $schedule), $data)
            ->assertRedirect(route('schedules.index'));

        $schedule->refresh();
        $this->assertSame('Updated Name', $schedule->subject_name);
        $this->assertFalse($schedule->is_active);
    }

    // ── delete ────────────────────────────────────────────────────────────
    public function test_admin_can_delete_schedule(): void
    {
        $schedule = Schedule::factory()->create();
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->delete(route('schedules.destroy', $schedule))
            ->assertRedirect(route('schedules.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($schedule);
    }

    public function test_petugas_lab_can_manage_assigned_lab_schedule(): void
    {
        $petugas = $this->makePetugasLab();
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($lab);
        $schedule = Schedule::factory()->create(['room_id' => $lab->id]);

        $this->assertTrue($petugas->can('update', $schedule));
        $this->assertTrue($petugas->can('delete', $schedule));
    }

    public function test_petugas_lab_cannot_manage_other_room_schedule(): void
    {
        $petugas = $this->makePetugasLab();
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherRoom = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($assignedLab);
        $schedule = Schedule::factory()->create(['room_id' => $otherRoom->id]);

        $this->assertFalse($petugas->can('update', $schedule));
        $this->assertFalse($petugas->can('delete', $schedule));
    }

    public function test_dosen_with_fake_lab_assignment_cannot_manage_schedule(): void
    {
        $dosen = $this->makeDosen();
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $dosen->assignedLabs()->attach($lab);
        $schedule = Schedule::factory()->create(['room_id' => $lab->id]);

        $this->assertFalse($dosen->can('update', $schedule));
        $this->assertFalse($dosen->can('delete', $schedule));
    }

    public function test_mahasiswa_with_fake_lab_assignment_cannot_manage_schedule(): void
    {
        $mahasiswa = $this->makeMahasiswa();
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $mahasiswa->assignedLabs()->attach($lab);
        $schedule = Schedule::factory()->create(['room_id' => $lab->id]);

        $this->assertFalse($mahasiswa->can('update', $schedule));
        $this->assertFalse($mahasiswa->can('delete', $schedule));
    }

    public function test_petugas_lab_cannot_create_schedule_outside_assigned_lab(): void
    {
        $petugas = $this->makePetugasLab();
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($assignedLab);

        $data = [
            'room_id' => $otherLab->id,
            'subject_name' => 'Jadwal Lab Lain',
            'day' => 'senin',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'effective_start_date' => '2025-09-01',
            'effective_end_date' => '2025-12-31',
            'semester' => 'ganjil 2025/2026',
            'academic_year' => '2025/2026',
        ];

        $this->actingAs($petugas)
            ->post(route('schedules.store'), $data)
            ->assertForbidden();
    }

    public function test_petugas_lab_cannot_move_schedule_to_other_lab(): void
    {
        $petugas = $this->makePetugasLab();
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($assignedLab);
        $schedule = Schedule::factory()->create(['room_id' => $assignedLab->id]);

        $data = [
            'room_id' => $otherLab->id,
            'subject_name' => $schedule->subject_name,
            'lecturer_name' => $schedule->lecturer_name,
            'day' => $schedule->day,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'effective_start_date' => $schedule->effective_start_date->format('Y-m-d'),
            'effective_end_date' => $schedule->effective_end_date->format('Y-m-d'),
            'semester' => $schedule->semester,
            'academic_year' => $schedule->academic_year,
        ];

        $this->actingAs($petugas)
            ->put(route('schedules.update', $schedule), $data)
            ->assertForbidden();
    }
}

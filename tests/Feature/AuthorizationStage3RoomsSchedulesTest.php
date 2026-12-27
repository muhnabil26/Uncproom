<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationStage3RoomsSchedulesTest extends TestCase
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

    private function makeLabOfficer(array $labIds = []): User
    {
        $officer = $this->makeGlobalAdmin();

        foreach ($labIds as $labId) {
            $officer->assignedLabs()->attach($labId);
        }

        $officer->forgetAssignedLabIdsCache();

        return $officer;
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

        $user->forgetAssignedLabIdsCache();

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function roomPayload(Room $room, array $overrides = []): array
    {
        return array_merge([
            'building_id' => $room->building_id,
            'code' => $room->code,
            'name' => $room->name.' Diubah',
            'type' => $room->type,
            'capacity' => $room->capacity + 1,
            'floor' => $room->floor,
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function schedulePayload(Room $room, array $overrides = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'subject_name' => 'Kuliah Stage 3',
            'day' => 'senin',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'effective_start_date' => '2025-09-01',
            'effective_end_date' => '2025-09-30',
            'semester' => 'ganjil 2025/2026',
            'academic_year' => '2025/2026',
        ], $overrides);
    }

    public function test_stage3_route_middleware_split_for_rooms_and_schedules(): void
    {
        $globalOnly = ['rooms.create', 'rooms.store', 'rooms.destroy'];
        $adminOnly = ['rooms.edit', 'rooms.update', 'schedules.create', 'schedules.store',
            'schedules.edit', 'schedules.update', 'schedules.destroy'];

        foreach ($globalOnly as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");
            $middleware = implode(',', $route->gatherMiddleware());
            $this->assertStringContainsString('global.admin', $middleware, "Route {$name} harus memakai global.admin.");
        }

        foreach ($adminOnly as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");
            $middleware = implode(',', $route->gatherMiddleware());
            $this->assertStringContainsString('role:admin', $middleware, "Route {$name} harus memakai role:admin.");
            $this->assertStringNotContainsString('global.admin', $middleware, "Route {$name} tidak boleh memakai global.admin (petugas lab berhak sesuai scope).");
        }

        foreach (['rooms.index', 'rooms.show', 'schedules.index', 'schedules.show'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route {$name} tidak ditemukan.");
            $middleware = implode(',', $route->gatherMiddleware());
            $this->assertStringContainsString('auth', $middleware, "Route {$name} harus tetap memakai auth.");
            $this->assertStringNotContainsString('global.admin', $middleware, "Route {$name} tidak boleh memakai global.admin.");
        }
    }

    public function test_global_admin_can_crud_all_rooms_and_schedules(): void
    {
        $admin = $this->makeGlobalAdmin();
        $building = Building::factory()->create();
        $facility = Facility::factory()->create();
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $schedule = Schedule::factory()->create(['room_id' => $lab->id]);

        $this->actingAs($admin)->get(route('rooms.create'))->assertOk();
        $this->actingAs($admin)->get(route('rooms.edit', $classroom))->assertOk();
        $this->actingAs($admin)->get(route('schedules.create'))->assertOk();
        $this->actingAs($admin)->get(route('schedules.edit', $schedule))->assertOk();

        $this->actingAs($admin)->post(route('rooms.store'), [
            'building_id' => $building->id,
            'code' => 'ST3GLB',
            'name' => 'Ruangan Global',
            'type' => Room::TYPE_RUANGAN,
            'capacity' => 40,
            'floor' => 2,
            'facility_ids' => [$facility->id],
        ])->assertRedirect(route('rooms.index'));
        $this->assertDatabaseHas('rooms', ['code' => 'ST3GLB']);

        $this->actingAs($admin)->put(route('rooms.update', $classroom), $this->roomPayload($classroom))
            ->assertRedirect(route('rooms.index'));
        $this->assertSame($classroom->name.' Diubah', $classroom->fresh()->name);

        $this->actingAs($admin)->post(route('schedules.store'), $this->schedulePayload($classroom))
            ->assertRedirect(route('schedules.index'));
        $this->assertDatabaseHas('schedules', ['subject_name' => 'Kuliah Stage 3']);

        $created = Schedule::where('subject_name', 'Kuliah Stage 3')->firstOrFail();
        $this->actingAs($admin)->put(route('schedules.update', $created), $this->schedulePayload($lab, [
            'subject_name' => 'Kuliah Stage 3 Revisi',
            'start_time' => '13:00',
            'end_time' => '15:00',
        ]))->assertRedirect(route('schedules.index'));
        $this->assertSame('Kuliah Stage 3 Revisi', $created->fresh()->subject_name);

        $this->actingAs($admin)->delete(route('schedules.destroy', $created))
            ->assertRedirect(route('schedules.index'));
        $this->assertModelMissing($created);

        $this->actingAs($admin)->delete(route('rooms.destroy', $classroom))
            ->assertRedirect(route('rooms.index'));
        $this->assertModelMissing($classroom);
    }

    public function test_lab_officer_can_only_update_assigned_lab_room_and_manage_its_schedules(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'code' => 'ST3LAB1']);
        $secondLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'code' => 'ST3LAB2']);
        $officer = $this->makeLabOfficer([$assignedLab->id, $secondLab->id]);
        $facility = Facility::factory()->create();

        $schedule = Schedule::factory()->create(['room_id' => $assignedLab->id]);

        // Room update on assigned lab works, including facility sync.
        $this->actingAs($officer)->get(route('rooms.edit', $assignedLab))->assertOk();
        $this->actingAs($officer)->put(route('rooms.update', $assignedLab), $this->roomPayload($assignedLab, [
            'facility_ids' => [$facility->id],
        ]))->assertRedirect(route('rooms.index'));
        $assignedLab->refresh();
        $this->assertSame('ST3LAB1', $assignedLab->code);
        $this->assertTrue($assignedLab->facilities->contains($facility));

        // Schedule create on assigned lab works.
        $this->actingAs($officer)->post(route('schedules.store'), $this->schedulePayload($assignedLab, [
            'start_time' => '13:00',
            'end_time' => '15:00',
        ]))->assertRedirect(route('schedules.index'));
        $this->assertDatabaseHas('schedules', ['room_id' => $assignedLab->id, 'start_time' => '13:00']);

        // Moving a schedule between two assigned labs is allowed.
        $this->actingAs($officer)->put(route('schedules.update', $schedule), $this->schedulePayload($secondLab, [
            'subject_name' => $schedule->subject_name,
            'lecturer_name' => $schedule->lecturer_name,
            'day' => $schedule->day,
            'start_time' => '16:00',
            'end_time' => '17:00',
            'effective_start_date' => $schedule->effective_start_date->format('Y-m-d'),
            'effective_end_date' => $schedule->effective_end_date->format('Y-m-d'),
            'semester' => $schedule->semester,
            'academic_year' => $schedule->academic_year,
        ]))->assertRedirect(route('schedules.index'));
        $this->assertSame($secondLab->id, $schedule->fresh()->room_id);

        // Deleting a schedule that now sits on an assigned lab works.
        $this->actingAs($officer)->delete(route('schedules.destroy', $schedule))
            ->assertRedirect(route('schedules.index'));
        $this->assertModelMissing($schedule);
    }

    public function test_lab_officer_is_blocked_from_room_create_delete_and_out_of_scope_room_updates(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'code' => 'ST3OWN']);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'code' => 'ST3OTH']);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN, 'code' => 'ST3CLS']);
        $officer = $this->makeLabOfficer([$assignedLab->id]);

        $this->actingAs($officer)->get(route('rooms.create'))->assertForbidden();
        $this->actingAs($officer)->post(route('rooms.store'), [
            'building_id' => $assignedLab->building_id,
            'code' => 'ST3FORBID',
            'name' => 'Tidak Boleh',
            'type' => Room::TYPE_LABORATORIUM,
            'capacity' => 10,
            'floor' => 1,
        ])->assertForbidden();
        $this->actingAs($officer)->postJson(route('rooms.store'), [
            'building_id' => $assignedLab->building_id,
            'code' => 'ST3FORBID2',
            'name' => 'Tidak Boleh JSON',
            'type' => Room::TYPE_LABORATORIUM,
            'capacity' => 10,
            'floor' => 1,
        ])->assertForbidden();

        // Delete stays global-only even for the officer's own assigned lab.
        $this->actingAs($officer)->delete(route('rooms.destroy', $assignedLab))->assertForbidden();

        // Update is refused for other labs and classrooms.
        $this->actingAs($officer)->get(route('rooms.edit', $otherLab))->assertForbidden();
        $this->actingAs($officer)->get(route('rooms.edit', $classroom))->assertForbidden();
        $this->actingAs($officer)->put(route('rooms.update', $otherLab), $this->roomPayload($otherLab))->assertForbidden();
        $this->actingAs($officer)->put(route('rooms.update', $classroom), $this->roomPayload($classroom))->assertForbidden();

        $this->assertDatabaseMissing('rooms', ['code' => 'ST3FORBID']);
        $this->assertDatabaseMissing('rooms', ['code' => 'ST3FORBID2']);
        $this->assertModelExists($assignedLab);
        $this->assertSame($otherLab->name, $otherLab->fresh()->name);
        $this->assertSame($classroom->name, $classroom->fresh()->name);
    }

    public function test_room_validation_cannot_be_manipulated_to_escape_officer_scope(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'code' => 'ST3MAN1']);
        $facility = Facility::factory()->create();
        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $originalName = $assignedLab->name;

        // Nonexistent building_id must fail validation without persisting.
        $this->actingAs($officer)->put(route('rooms.update', $assignedLab), $this->roomPayload($assignedLab, [
            'building_id' => 999999,
            'name' => 'Manipulasi Gedung',
        ]))->assertSessionHasErrors('building_id');

        // Nonexistent facility_id must fail validation without syncing.
        $this->actingAs($officer)->put(route('rooms.update', $assignedLab), $this->roomPayload($assignedLab, [
            'name' => 'Manipulasi Fasilitas',
            'facility_ids' => [999999],
        ]))->assertSessionHasErrors('facility_ids.0');

        $assignedLab->refresh();
        $this->assertSame($originalName, $assignedLab->name);
        $this->assertFalse($assignedLab->facilities->contains($facility));

        // Duplicate code in the *submitted* building is rejected on move.
        $targetBuilding = Building::factory()->create();
        Room::factory()->create([
            'building_id' => $targetBuilding->id,
            'code' => 'ST3MAN1',
            'type' => Room::TYPE_LABORATORIUM,
        ]);
        $global = $this->makeGlobalAdmin();

        $this->actingAs($global)->put(route('rooms.update', $assignedLab), $this->roomPayload($assignedLab, [
            'building_id' => $targetBuilding->id,
            'code' => 'ST3MAN1',
        ]))->assertSessionHasErrors('code');

        $this->assertSame($assignedLab->building_id, $assignedLab->fresh()->building_id);
    }

    public function test_lab_officer_schedule_manipulations_are_rejected(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);
        $officer = $this->makeLabOfficer([$assignedLab->id]);

        $ownSchedule = Schedule::factory()->create(['room_id' => $assignedLab->id]);
        $otherSchedule = Schedule::factory()->create(['room_id' => $otherLab->id]);
        $classSchedule = Schedule::factory()->create(['room_id' => $classroom->id]);

        $response = $this->actingAs($officer)->get(route('schedules.create'));
        $response->assertOk();
        $this->assertSame([$assignedLab->id], array_map('intval', $response->viewData('rooms')->pluck('id')->all()));

        $response = $this->actingAs($officer)->get(route('schedules.edit', $ownSchedule));
        $response->assertOk();
        $this->assertSame([$assignedLab->id], array_map('intval', $response->viewData('rooms')->pluck('id')->all()));

        $this->actingAs($officer)->get(route('schedules.edit', $otherSchedule))->assertForbidden();
        $this->actingAs($officer)->get(route('schedules.edit', $classSchedule))->assertForbidden();

        // Manipulated room_id on store.
        $this->actingAs($officer)->post(route('schedules.store'), $this->schedulePayload($otherLab))->assertForbidden();
        $this->actingAs($officer)->post(route('schedules.store'), $this->schedulePayload($classroom))->assertForbidden();

        // Manipulated room_id on update: moving own schedule out of scope.
        $this->actingAs($officer)->put(route('schedules.update', $ownSchedule), $this->schedulePayload($otherLab, [
            'subject_name' => $ownSchedule->subject_name,
            'day' => $ownSchedule->day,
            'start_time' => '16:00',
            'end_time' => '17:00',
            'effective_start_date' => $ownSchedule->effective_start_date->format('Y-m-d'),
            'effective_end_date' => $ownSchedule->effective_end_date->format('Y-m-d'),
            'semester' => $ownSchedule->semester,
            'academic_year' => $ownSchedule->academic_year,
        ]))->assertForbidden();
        $this->actingAs($officer)->put(route('schedules.update', $ownSchedule), $this->schedulePayload($classroom, [
            'subject_name' => $ownSchedule->subject_name,
            'day' => $ownSchedule->day,
            'start_time' => '16:00',
            'end_time' => '17:00',
            'effective_start_date' => $ownSchedule->effective_start_date->format('Y-m-d'),
            'effective_end_date' => $ownSchedule->effective_end_date->format('Y-m-d'),
            'semester' => $ownSchedule->semester,
            'academic_year' => $ownSchedule->academic_year,
        ]))->assertForbidden();

        // Out-of-scope schedules cannot be updated or deleted directly.
        $this->actingAs($officer)->put(route('schedules.update', $otherSchedule), $this->schedulePayload($otherLab))->assertForbidden();
        $this->actingAs($officer)->delete(route('schedules.destroy', $otherSchedule))->assertForbidden();
        $this->actingAs($officer)->delete(route('schedules.destroy', $classSchedule))->assertForbidden();

        $this->assertSame($assignedLab->id, $ownSchedule->fresh()->room_id);
        $this->assertModelExists($otherSchedule);
        $this->assertModelExists($classSchedule);
        $this->assertDatabaseMissing('schedules', ['room_id' => $classroom->id, 'subject_name' => 'Kuliah Stage 3']);
    }

    public function test_dosen_and_mahasiswa_read_rooms_and_schedules_but_cannot_mutate(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);
        $schedule = Schedule::factory()->create(['room_id' => $lab->id]);

        $actors = [
            'dosen' => $this->makeUserWithRole('dosen', attachLab: true),
            'mahasiswa' => $this->makeUserWithRole('mahasiswa', attachLab: true),
        ];

        foreach ($actors as $actor) {
            $this->actingAs($actor)->get(route('rooms.index'))->assertOk();
            $this->actingAs($actor)->get(route('rooms.show', $lab))->assertOk();
            $this->actingAs($actor)->get(route('rooms.show', $classroom))->assertOk();
            $this->actingAs($actor)->get(route('schedules.index'))->assertOk();
            $this->actingAs($actor)->get(route('schedules.show', $schedule))->assertOk();

            $this->actingAs($actor)->get(route('rooms.create'))->assertForbidden();
            $this->actingAs($actor)->post(route('rooms.store'), $this->roomPayload($lab, ['code' => 'ST3NOPE']))->assertForbidden();
            $this->actingAs($actor)->get(route('rooms.edit', $lab))->assertForbidden();
            $this->actingAs($actor)->put(route('rooms.update', $lab), $this->roomPayload($lab))->assertForbidden();
            $this->actingAs($actor)->delete(route('rooms.destroy', $lab))->assertForbidden();

            $this->actingAs($actor)->get(route('schedules.create'))->assertForbidden();
            $this->actingAs($actor)->post(route('schedules.store'), $this->schedulePayload($lab))->assertForbidden();
            $this->actingAs($actor)->get(route('schedules.edit', $schedule))->assertForbidden();
            $this->actingAs($actor)->put(route('schedules.update', $schedule), $this->schedulePayload($lab))->assertForbidden();
            $this->actingAs($actor)->delete(route('schedules.destroy', $schedule))->assertForbidden();

            $this->assertFalse($actor->can('create', new Room));
            $this->assertFalse($actor->can('update', $lab));
            $this->assertFalse($actor->can('delete', $lab));
            $this->assertFalse($actor->can('create', new Schedule));
            $this->assertFalse($actor->can('update', $schedule));
            $this->assertFalse($actor->can('delete', $schedule));
        }

        $this->assertDatabaseMissing('rooms', ['code' => 'ST3NOPE']);
        $this->assertModelExists($schedule);
        $this->assertSame($lab->name, $lab->fresh()->name);
    }

    public function test_dosen_lecturer_of_schedule_still_cannot_manage_it_under_current_policy(): void
    {
        // Current berlaku + plan matrix §3.4: dosen does not manage schedules.
        // No ownership-based dosen schedule right is granted in Stage 3; this
        // sub-decision is documented in the Stage 3 report instead of guessed.
        $dosen = $this->makeUserWithRole('dosen');
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $schedule = Schedule::factory()->create([
            'room_id' => $lab->id,
            'lecturer_id' => $dosen->id,
        ]);

        $this->assertFalse($dosen->can('update', $schedule));
        $this->actingAs($dosen)->put(route('schedules.update', $schedule), $this->schedulePayload($lab))->assertForbidden();
        $this->actingAs($dosen)->delete(route('schedules.destroy', $schedule))->assertForbidden();
    }

    public function test_room_and_schedule_policies_match_stage3_matrix(): void
    {
        $global = $this->makeGlobalAdmin();
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $officerSchedule = Schedule::factory()->create(['room_id' => $assignedLab->id]);
        $otherSchedule = Schedule::factory()->create(['room_id' => $otherLab->id]);

        $this->assertTrue($global->can('create', new Room));
        $this->assertTrue($global->can('update', $classroom));
        $this->assertTrue($global->can('delete', $classroom));
        $this->assertTrue($global->can('create', new Schedule));
        $this->assertTrue($global->can('update', $otherSchedule));
        $this->assertTrue($global->can('delete', $otherSchedule));

        $this->assertFalse($officer->can('create', new Room));
        $this->assertTrue($officer->can('update', $assignedLab));
        $this->assertFalse($officer->can('update', $otherLab));
        $this->assertFalse($officer->can('update', $classroom));
        $this->assertFalse($officer->can('delete', $assignedLab));
        $this->assertTrue($officer->can('create', new Schedule));
        $this->assertTrue($officer->can('update', $officerSchedule));
        $this->assertFalse($officer->can('update', $otherSchedule));
        $this->assertFalse($officer->can('delete', $otherSchedule));

        foreach ([$assignedLab, $classroom] as $room) {
            $this->assertTrue($global->can('view', $room));
            $this->assertTrue($officer->can('view', $room));
        }
        $this->assertTrue($officer->can('viewAny', Room::class));
        $this->assertTrue($officer->can('viewAny', Schedule::class));
    }

    public function test_index_pages_show_read_data_but_only_authorized_mutation_controls(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'name' => 'Lab Tugas Stage3']);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'name' => 'Lab Lain Stage3']);
        $officer = $this->makeLabOfficer([$assignedLab->id]);

        $ownSchedule = Schedule::factory()->create(['room_id' => $assignedLab->id, 'subject_name' => 'MK Tugas']);
        $otherSchedule = Schedule::factory()->create(['room_id' => $otherLab->id, 'subject_name' => 'MK Lain']);

        // Rooms: register is read for all (plan matrix §3.5); mutation
        // controls follow the policy per row.
        $roomsResponse = $this->actingAs($officer)->get(route('rooms.index'));
        $roomsResponse->assertOk()
            ->assertSee('Lab Tugas Stage3')
            ->assertSee('Lab Lain Stage3')
            ->assertSee(route('rooms.edit', $assignedLab), false)
            ->assertDontSee(route('rooms.edit', $otherLab), false)
            ->assertDontSee(route('rooms.create'), false)
            ->assertDontSeeText('Hapus');

        $roomShow = $this->actingAs($officer)->get(route('rooms.show', $assignedLab));
        $roomShow->assertOk()
            ->assertSee(route('rooms.edit', $assignedLab), false)
            ->assertDontSeeText('Hapus');

        // Schedules: register is read for all (plan matrix §3.4); per-row
        // controls follow the policy.
        $scheduleResponse = $this->actingAs($officer)->get(route('schedules.index'));
        $scheduleResponse->assertOk()
            ->assertSee('MK Tugas')
            ->assertSee('MK Lain')
            ->assertSee(route('schedules.edit', $ownSchedule), false)
            ->assertDontSee(route('schedules.edit', $otherSchedule), false);
    }

    public function test_schedule_cannot_overlap_active_reservation(): void
    {
        $admin = $this->makeGlobalAdmin();
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $owner = $this->makeUserWithRole('mahasiswa');

        Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $lab->id,
            'reservation_date' => '2025-09-08',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)->post(route('schedules.store'), $this->schedulePayload($lab))
            ->assertSessionHasErrors('time');
        $this->assertDatabaseMissing('schedules', ['subject_name' => 'Kuliah Stage 3', 'room_id' => $lab->id]);

        // A cancelled reservation on the same slot does not block.
        Reservation::where('room_id', $lab->id)->update(['status' => 'cancelled']);
        $this->actingAs($admin)->post(route('schedules.store'), $this->schedulePayload($lab))
            ->assertRedirect(route('schedules.index'));
        $schedule = Schedule::where('subject_name', 'Kuliah Stage 3')->firstOrFail();

        // Updating into an active pending reservation is also blocked.
        Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $lab->id,
            'reservation_date' => '2025-09-15',
            'start_time' => '13:00',
            'end_time' => '15:00',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->put(route('schedules.update', $schedule), $this->schedulePayload($lab, [
            'start_time' => '14:00',
            'end_time' => '16:00',
        ]))->assertSessionHasErrors('time');

        $this->assertSame('08:00', $schedule->fresh()->start_time);
    }

    public function test_guest_is_redirected_from_room_and_schedule_endpoints(): void
    {
        $room = Room::factory()->create();
        $schedule = Schedule::factory()->create(['room_id' => $room->id]);

        $this->get(route('rooms.index'))->assertRedirect(route('login'));
        $this->get(route('rooms.show', $room))->assertRedirect(route('login'));
        $this->get(route('rooms.create'))->assertRedirect(route('login'));
        $this->get(route('rooms.edit', $room))->assertRedirect(route('login'));
        $this->get(route('schedules.index'))->assertRedirect(route('login'));
        $this->get(route('schedules.show', $schedule))->assertRedirect(route('login'));
        $this->get(route('schedules.create'))->assertRedirect(route('login'));
        $this->getJson(route('rooms.index'))->assertUnauthorized();
    }

    public function test_model_binding_and_direct_urls_do_not_bypass_policy(): void
    {
        $global = $this->makeGlobalAdmin();
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $officer = $this->makeLabOfficer([$assignedLab->id]);

        $this->actingAs($global)->get(route('rooms.edit', 999999))->assertNotFound();
        $this->actingAs($officer)->get('/rooms/'.$assignedLab->id.'/edit')->assertOk();
        $this->actingAs($officer)->get('/rooms/create')->assertForbidden();
        $mahasiswa = $this->makeUserWithRole('mahasiswa');
        $this->actingAs($mahasiswa)->get('/rooms/'.$assignedLab->id.'/edit')->assertForbidden();
        $this->actingAs($mahasiswa)->get('/schedules/create')->assertForbidden();
    }
}

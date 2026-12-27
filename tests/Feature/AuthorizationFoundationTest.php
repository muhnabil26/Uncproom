<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthorizationFoundationTest extends TestCase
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

    private function makeLabOfficer(Room $lab): User
    {
        $user = $this->makeGlobalAdmin();
        $user->assignedLabs()->attach($lab->id);

        return $user;
    }

    private function makeUserWithRole(string $roleSlug): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $roleSlug)->firstOrFail()->id,
            'is_active' => true,
        ]);
    }

    public function test_global_admin_can_manage_any_lab(): void
    {
        $admin = $this->makeGlobalAdmin();
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $this->assertTrue($admin->canManageLab($lab));
        $this->assertTrue($admin->canManageLab($classroom));
        $this->assertTrue($admin->canManageRoomId($classroom->id));
    }

    public function test_lab_officer_can_only_manage_assigned_lab(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $officer = $this->makeLabOfficer($assignedLab);

        $this->assertTrue($officer->canManageLab($assignedLab));
        $this->assertTrue($officer->canManageRoomId($assignedLab->id));
        $this->assertFalse($officer->canManageLab($otherLab));
        $this->assertFalse($officer->canManageRoomId($otherLab->id));
    }

    public function test_lab_officer_cannot_manage_non_laboratorium_room(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);
        $officer = $this->makeLabOfficer($lab);

        $this->assertFalse($officer->canManageLab($classroom));
        $this->assertFalse($officer->canManageRoomId($classroom->id));
    }

    public function test_admin_with_only_non_laboratorium_assignment_is_not_global_admin(): void
    {
        $admin = $this->makeGlobalAdmin();
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $admin->assignedLabs()->attach($classroom->id);

        $this->assertFalse($admin->isGlobalAdmin());
        $this->assertTrue($admin->isLabOfficer());
        $this->assertFalse($admin->canManageLab($classroom));
        $this->assertFalse($admin->canManageRoomId($classroom->id));
        $this->assertFalse($admin->canManageLab($lab));
    }

    public function test_dosen_with_fake_assignment_cannot_manage_lab(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $dosen = $this->makeUserWithRole('dosen');
        $dosen->assignedLabs()->attach($lab->id);

        $this->assertFalse($dosen->canManageLab($lab));
        $this->assertFalse($dosen->canManageRoomId($lab->id));
        $this->assertFalse($dosen->canProcessReservationForRoom($lab->id));
    }

    public function test_mahasiswa_with_fake_assignment_cannot_manage_lab(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');
        $mahasiswa->assignedLabs()->attach($lab->id);

        $this->assertFalse($mahasiswa->canManageLab($lab));
        $this->assertFalse($mahasiswa->canManageRoomId($lab->id));
        $this->assertFalse($mahasiswa->canProcessReservationForRoom($lab->id));
    }

    public function test_reservation_visibility_scope_respects_role_and_assignment(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $officer = $this->makeLabOfficer($assignedLab);
        $global = $this->makeGlobalAdmin();
        $dosen = $this->makeUserWithRole('dosen');
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        $assignedReservation = Reservation::factory()->create([
            'room_id' => $assignedLab->id,
            'user_id' => $mahasiswa->id,
        ]);
        $otherReservation = Reservation::factory()->create([
            'room_id' => $otherLab->id,
            'user_id' => $dosen->id,
        ]);

        $this->assertEqualsCanonicalizing(
            [$assignedReservation->id, $otherReservation->id],
            Reservation::visibleTo($global)->pluck('id')->all()
        );
        $this->assertSame(
            [$assignedReservation->id],
            Reservation::visibleTo($officer)->pluck('id')->all()
        );
        $this->assertSame(
            [$assignedReservation->id],
            Reservation::visibleTo($mahasiswa)->pluck('id')->all()
        );
        $this->assertSame(
            [$otherReservation->id],
            Reservation::visibleTo($dosen)->pluck('id')->all()
        );
    }

    public function test_room_reviewer_scope_only_returns_authorized_admins(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $global = $this->makeGlobalAdmin();
        $assignedOfficer = $this->makeLabOfficer($lab);
        $otherOfficer = $this->makeLabOfficer($otherLab);
        $dosen = $this->makeUserWithRole('dosen');
        $dosen->assignedLabs()->attach($lab->id);

        $labReviewers = User::reviewersForRoom($lab)->pluck('id')->all();

        $this->assertContains($global->id, $labReviewers);
        $this->assertContains($assignedOfficer->id, $labReviewers);
        $this->assertNotContains($otherOfficer->id, $labReviewers);
        $this->assertNotContains($dosen->id, $labReviewers);

        $classroomReviewers = User::reviewersForRoom($classroom)->pluck('id')->all();

        $this->assertContains($global->id, $classroomReviewers);
        $this->assertNotContains($assignedOfficer->id, $classroomReviewers);
        $this->assertNotContains($otherOfficer->id, $classroomReviewers);
        $this->assertNotContains($dosen->id, $classroomReviewers);
    }

    public function test_schedule_policy_rejects_non_admin_with_fake_assignment(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $schedule = Schedule::factory()->create(['room_id' => $lab->id]);

        foreach (['dosen', 'mahasiswa'] as $roleSlug) {
            $user = $this->makeUserWithRole($roleSlug);
            $user->assignedLabs()->attach($lab->id);

            $this->assertFalse($user->can('update', $schedule));
            $this->assertFalse($user->can('delete', $schedule));
        }
    }

    public function test_global_admin_middleware_rejects_lab_officer_and_non_admins(): void
    {
        Route::middleware(['auth', 'global.admin'])
            ->get('/_test/global-admin-only', fn () => 'ok');

        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer($lab);
        $dosen = $this->makeUserWithRole('dosen');
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        $this->actingAs($global)
            ->get('/_test/global-admin-only')
            ->assertOk();

        $this->actingAs($officer)
            ->get('/_test/global-admin-only')
            ->assertForbidden();

        $this->actingAs($dosen)
            ->get('/_test/global-admin-only')
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->get('/_test/global-admin-only')
            ->assertForbidden();
    }

    public function test_laboratorium_room_type_constant_matches_database_value(): void
    {
        $this->assertSame('laboratorium', Room::TYPE_LABORATORIUM);

        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $officer = $this->makeLabOfficer($lab);

        $this->assertTrue($officer->canManageLab($lab));
    }
}

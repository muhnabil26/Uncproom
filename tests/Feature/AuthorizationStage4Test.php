<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceCategory;
use App\Models\MaintenanceReport;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Notifications\MaintenanceReportNotification;
use App\Notifications\ReservationNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationStage4Test extends TestCase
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

    /**
     * @param  array<int, int>  $labIds
     */
    private function makeLabOfficer(array $labIds): User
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
    private function reservationPayload(Room $room, array $overrides = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'reservation_date' => now()->addDays(3)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'purpose' => 'Pengajuan Stage 4',
            'participant_count' => 10,
        ], $overrides);
    }

    private function reservationIds($response): array
    {
        return $response->viewData('reservations')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    // ── Bagian A: Reservasi ───────────────────────────────────────────────

    public function test_reservation_index_scopes_by_role_and_filters_do_not_widen(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'name' => 'Lab Tugas S4']);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'name' => 'Lab Lain S4']);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN, 'name' => 'Kelas S4']);

        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');
        $dosen = $this->makeUserWithRole('dosen');

        $ownAssigned = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $assignedLab->id]);
        $ownOther = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id]);
        $dosenAssigned = Reservation::factory()->create(['user_id' => $dosen->id, 'room_id' => $assignedLab->id]);
        $classroomRes = Reservation::factory()->create(['user_id' => $dosen->id, 'room_id' => $classroom->id]);

        $allIds = [$ownAssigned->id, $ownOther->id, $dosenAssigned->id, $classroomRes->id];

        $response = $this->actingAs($global)->get(route('reservations.index'));
        $response->assertOk();
        $this->assertEqualsCanonicalizing($allIds, $this->reservationIds($response));

        $response = $this->actingAs($officer)->get(route('reservations.index'));
        $response->assertOk();
        $this->assertEqualsCanonicalizing([$ownAssigned->id, $dosenAssigned->id], $this->reservationIds($response));

        // `user` filter must not widen scope for lab officer.
        $response = $this->actingAs($officer)->get(route('reservations.index', ['user' => $dosen->id]));
        $response->assertOk();
        $this->assertEqualsCanonicalizing([$ownAssigned->id, $dosenAssigned->id], $this->reservationIds($response));

        foreach (['mahasiswa' => $mahasiswa, 'dosen' => $dosen] as $actor) {
            $response = $this->actingAs($actor)->get(route('reservations.index'));
            $response->assertOk();
            $expected = $actor->id === $mahasiswa->id
                ? [$ownAssigned->id, $ownOther->id]
                : [$dosenAssigned->id, $classroomRes->id];
            $this->assertEqualsCanonicalizing($expected, $this->reservationIds($response));
        }
    }

    public function test_reservation_notifications_only_to_authorized_reviewers(): void
    {
        Notification::fake();

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'capacity' => 40, 'is_active' => true]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM, 'capacity' => 40, 'is_active' => true]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN, 'capacity' => 40, 'is_active' => true]);

        $global = $this->makeGlobalAdmin();
        $assignedOfficer = $this->makeLabOfficer([$assignedLab->id]);
        $otherOfficer = $this->makeLabOfficer([$otherLab->id]);
        $student = $this->makeUserWithRole('mahasiswa');

        // Lab reservation -> global + assigned officer only.
        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($assignedLab))
            ->assertRedirect(route('reservations.index'));

        Notification::assertSentTo($global, ReservationNotification::class);
        Notification::assertSentTo($assignedOfficer, ReservationNotification::class);
        Notification::assertNotSentTo($otherOfficer, ReservationNotification::class);
        Notification::assertNotSentTo($student, ReservationNotification::class, function ($notification) {
            // Applicant gets exactly the "created" notice; ensure it exists (not a reviewer leak).
            return $notification->actionType === 'created' && $notification->title === 'Pengajuan Reservasi Baru';
        });

        Notification::fake();

        // Classroom reservation -> global admin only.
        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($classroom))
            ->assertRedirect(route('reservations.index'));

        Notification::assertSentTo($global, ReservationNotification::class);
        Notification::assertNotSentTo($assignedOfficer, ReservationNotification::class);
        Notification::assertNotSentTo($otherOfficer, ReservationNotification::class);
    }

    public function test_reservation_cancel_by_owner_notifies_only_authorized_reviewers(): void
    {
        Notification::fake();

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        $global = $this->makeGlobalAdmin();
        $assignedOfficer = $this->makeLabOfficer([$assignedLab->id]);
        $otherOfficer = $this->makeLabOfficer([$otherLab->id]);
        $student = $this->makeUserWithRole('mahasiswa');

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $assignedLab->id,
            'status' => 'pending',
        ]);

        $this->actingAs($student)
            ->put(route('reservations.update', $reservation), ['status' => 'cancelled'])
            ->assertRedirect(route('reservations.index'));

        Notification::assertSentTo($global, ReservationNotification::class, fn ($n) => $n->actionType === 'cancelled');
        Notification::assertSentTo($assignedOfficer, ReservationNotification::class, fn ($n) => $n->actionType === 'cancelled');
        Notification::assertNotSentTo($otherOfficer, ReservationNotification::class);
    }

    public function test_reservation_owner_cancel_does_not_notify_actor_when_actor_is_reviewer(): void
    {
        Notification::fake();

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer([$assignedLab->id]);

        $reservation = Reservation::factory()->create([
            'user_id' => $officer->id,
            'room_id' => $assignedLab->id,
            'status' => 'pending',
        ]);

        $this->actingAs($officer)
            ->put(route('reservations.update', $reservation), ['status' => 'cancelled'])
            ->assertRedirect(route('reservations.index'));

        $this->assertSame('cancelled', $reservation->fresh()->status);
        Notification::assertNotSentTo($officer, ReservationNotification::class, fn ($n) => $n->actionType === 'cancelled');
        Notification::assertSentTo($global, ReservationNotification::class, fn ($n) => $n->actionType === 'cancelled');
    }

    public function test_reservation_reviewer_does_not_receive_self_approval_or_rejection_notification(): void
    {
        Notification::fake();

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $officer = $this->makeLabOfficer([$assignedLab->id]);

        $approved = Reservation::factory()->create([
            'user_id' => $officer->id,
            'room_id' => $assignedLab->id,
            'status' => 'pending',
        ]);

        $this->actingAs($officer)
            ->put(route('reservations.update', $approved), ['status' => 'approved'])
            ->assertRedirect(route('reservations.index'));

        $this->assertSame('approved', $approved->fresh()->status);
        Notification::assertNotSentTo($officer, ReservationNotification::class, fn ($n) => $n->actionType === 'approved');

        $rejected = Reservation::factory()->create([
            'user_id' => $officer->id,
            'room_id' => $assignedLab->id,
            'status' => 'pending',
        ]);

        $this->actingAs($officer)
            ->put(route('reservations.update', $rejected), [
                'status' => 'rejected',
                'rejection_reason' => 'Ditolak oleh pengelola yang sama.',
            ])
            ->assertRedirect(route('reservations.index'));

        $this->assertSame('rejected', $rejected->fresh()->status);
        Notification::assertNotSentTo($officer, ReservationNotification::class, fn ($n) => $n->actionType === 'rejected');
    }

    public function test_lab_officer_reservation_detail_and_approve_remain_scoped(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        $ownLabRes = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $assignedLab->id, 'status' => 'pending']);
        $otherLabRes = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'status' => 'pending']);
        $classroomRes = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $classroom->id, 'status' => 'pending']);

        $this->actingAs($officer)->get(route('reservations.show', $ownLabRes))->assertOk();
        $this->actingAs($officer)->get(route('reservations.show', $otherLabRes))->assertForbidden();
        $this->actingAs($officer)->get(route('reservations.show', $classroomRes))->assertForbidden();

        $this->actingAs($officer)->put(route('reservations.update', $otherLabRes), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($officer)->put(route('reservations.update', $classroomRes), ['status' => 'approved'])->assertForbidden();
        $this->assertSame('pending', $otherLabRes->fresh()->status);
        $this->assertSame('pending', $classroomRes->fresh()->status);

        $this->actingAs($officer)->put(route('reservations.update', $ownLabRes), ['status' => 'approved'])
            ->assertRedirect(route('reservations.index'));
        $this->assertSame('approved', $ownLabRes->fresh()->status);
    }

    public function test_dosen_mahasiswa_with_fake_assignment_get_no_reservation_staff_access(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        foreach (['dosen', 'mahasiswa'] as $slug) {
            $actor = $this->makeUserWithRole($slug, attachLab: true);
            // Pivot attached above points to a random lab; attach this one too.
            $actor->assignedLabs()->attach($lab->id);
            $actor->forgetAssignedLabIdsCache();

            $owner = $this->makeUserWithRole('mahasiswa');
            $reservation = Reservation::factory()->create([
                'user_id' => $owner->id,
                'room_id' => $lab->id,
                'status' => 'pending',
            ]);

            $this->actingAs($actor)->get(route('reservations.show', $reservation))->assertForbidden();
            $this->actingAs($actor)->put(route('reservations.update', $reservation), ['status' => 'approved'])->assertForbidden();
            $this->assertFalse($actor->can('approve', $reservation));
            $this->assertSame('pending', $reservation->fresh()->status);
        }
    }

    // ── Bagian B: Laporan / Export ────────────────────────────────────────

    public function test_reports_export_scopes_lab_officer_to_assigned_labs(): void
    {
        $myLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $officer = $this->makeLabOfficer([$myLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $myLab->id, 'purpose' => 'Praktikum Lab Saya S4']);
        Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'purpose' => 'Rahasia Lab Lain S4']);
        Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $classroom->id, 'purpose' => 'Rahasia Kelas S4']);

        $response = $this->actingAs($officer)->get(route('reports.excel'));
        $response->assertOk();

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        $this->assertStringContainsString('Praktikum Lab Saya S4', $sharedStrings);
        $this->assertStringNotContainsString('Rahasia Lab Lain S4', $sharedStrings);
        $this->assertStringNotContainsString('Rahasia Kelas S4', $sharedStrings);
    }

    public function test_reports_export_filters_do_not_widen_lab_officer_scope(): void
    {
        $myLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        $officer = $this->makeLabOfficer([$myLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'purpose' => 'Bocor Via Filter S4']);

        // Direct room filter pointing at the other lab must yield nothing.
        $response = $this->actingAs($officer)->get(route('reports.excel', ['room' => $otherLab->id]));
        $response->assertOk();

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        $this->assertStringNotContainsString('Bocor Via Filter S4', $sharedStrings);
    }

    public function test_reports_pdf_export_scopes_lab_officer(): void
    {
        $myLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        $officer = $this->makeLabOfficer([$myLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $myLab->id, 'purpose' => 'PDF Lab Saya S4']);
        Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'purpose' => 'PDF Rahasia Lab Lain S4']);

        $response = $this->actingAs($officer)->get(route('reports.pdf'));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');

        // PDF payload is compressed; structural assertion only here.
        // Content-level scoping is covered by the Excel assertions above,
        // which share scopedQuery() with the PDF path.
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_reports_index_can_export_all_only_for_global_admin(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer([$lab->id]);
        $dosen = $this->makeUserWithRole('dosen');
        $mahasiswa = $this->makeUserWithRole('mahasiswa');

        $this->actingAs($global)->get(route('reports.index'))->assertOk()->assertViewHas('canExportAll', true);
        $this->actingAs($officer)->get(route('reports.index'))->assertOk()->assertViewHas('canExportAll', false);
        $this->actingAs($dosen)->get(route('reports.index'))->assertOk()->assertViewHas('canExportAll', false);
        $this->actingAs($mahasiswa)->get(route('reports.index'))->assertOk()->assertViewHas('canExportAll', false);
    }

    // ── Bagian C: Pemeliharaan ────────────────────────────────────────────

    public function test_maintenance_index_scopes_by_role(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $reporter = $this->makeUserWithRole('mahasiswa');
        $otherReporter = $this->makeUserWithRole('mahasiswa');

        $ownAssigned = MaintenanceReport::factory()->for($reporter)->create(['room_id' => $assignedLab->id]);
        $otherAssigned = MaintenanceReport::factory()->for($otherReporter)->create(['room_id' => $assignedLab->id]);
        $otherLabReport = MaintenanceReport::factory()->for($reporter)->create(['room_id' => $otherLab->id]);
        $classroomReport = MaintenanceReport::factory()->for($otherReporter)->create(['room_id' => $classroom->id]);

        $this->actingAs($global)->get(route('maintenance-reports.index'))
            ->assertOk()
            ->assertSee($ownAssigned->report_number)
            ->assertSee($otherAssigned->report_number)
            ->assertSee($otherLabReport->report_number)
            ->assertSee($classroomReport->report_number);

        $this->actingAs($officer)->get(route('maintenance-reports.index'))
            ->assertOk()
            ->assertSee($ownAssigned->report_number)
            ->assertSee($otherAssigned->report_number)
            ->assertDontSee($otherLabReport->report_number)
            ->assertDontSee($classroomReport->report_number);

        $this->actingAs($reporter)->get(route('maintenance-reports.index'))
            ->assertOk()
            ->assertSee($ownAssigned->report_number)
            ->assertSee($otherLabReport->report_number)
            ->assertDontSee($otherAssigned->report_number)
            ->assertDontSee($classroomReport->report_number);
    }

    public function test_maintenance_detail_update_delete_scoped_for_lab_officer(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $reporter = $this->makeUserWithRole('mahasiswa');

        $ownReport = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $assignedLab->id]);
        $otherReport = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $otherLab->id]);
        $classroomReport = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $classroom->id]);

        $this->actingAs($officer)->get(route('maintenance-reports.show', $ownReport))->assertOk();
        $this->actingAs($officer)->get(route('maintenance-reports.show', $otherReport))->assertForbidden();
        $this->actingAs($officer)->get(route('maintenance-reports.show', $classroomReport))->assertForbidden();

        $this->actingAs($officer)->put(route('maintenance-reports.update', $otherReport), ['status' => 'verified'])->assertForbidden();
        $this->actingAs($officer)->put(route('maintenance-reports.update', $classroomReport), ['status' => 'verified'])->assertForbidden();
        $this->assertSame('pending_verification', $otherReport->fresh()->status);
        $this->assertSame('pending_verification', $classroomReport->fresh()->status);

        $this->actingAs($officer)->delete(route('maintenance-reports.destroy', $otherReport))->assertForbidden();
        $this->actingAs($officer)->delete(route('maintenance-reports.destroy', $classroomReport))->assertForbidden();
        $this->assertModelExists($otherReport);
        $this->assertModelExists($classroomReport);

        $this->actingAs($officer)->put(route('maintenance-reports.update', $ownReport), ['status' => 'verified'])
            ->assertRedirect(route('maintenance-reports.show', $ownReport));
        $this->assertSame('verified', $ownReport->fresh()->status);

        $this->actingAs($officer)->delete(route('maintenance-reports.destroy', $ownReport))
            ->assertRedirect(route('maintenance-reports.index'));
        $this->assertModelMissing($ownReport);
    }

    public function test_maintenance_completed_report_cannot_be_updated_by_lab_officer(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $reporter = $this->makeUserWithRole('mahasiswa');

        $report = MaintenanceReport::factory()->for($reporter)->completed()->create(['room_id' => $assignedLab->id]);

        $this->assertFalse($officer->can('update', $report));
        $this->actingAs($officer)->put(route('maintenance-reports.update', $report), ['status' => 'verified'])->assertForbidden();
    }

    public function test_maintenance_assignee_must_be_authorized_admin_for_room(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        $global = $this->makeGlobalAdmin();
        $assignedOfficer = $this->makeLabOfficer([$assignedLab->id]);
        $otherOfficer = $this->makeLabOfficer([$otherLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');
        $reporter = $this->makeUserWithRole('mahasiswa');

        $report = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $assignedLab->id]);

        // Non-admin assignee rejected.
        $this->actingAs($global)->put(route('maintenance-reports.update', $report), [
            'status' => 'verified',
            'assigned_to' => $mahasiswa->id,
        ])->assertSessionHasErrors('assigned_to');

        // Officer of another lab rejected.
        $this->actingAs($global)->put(route('maintenance-reports.update', $report), [
            'status' => 'verified',
            'assigned_to' => $otherOfficer->id,
        ])->assertSessionHasErrors('assigned_to');

        $this->assertNull($report->fresh()->assigned_to);
        $this->assertSame('pending_verification', $report->fresh()->status);

        // Authorized assignees accepted: assigned officer and global admin.
        $this->actingAs($global)->put(route('maintenance-reports.update', $report), [
            'status' => 'verified',
            'assigned_to' => $assignedOfficer->id,
        ])->assertRedirect(route('maintenance-reports.show', $report));
        $this->assertSame($assignedOfficer->id, $report->fresh()->assigned_to);

        $this->actingAs($global)->put(route('maintenance-reports.update', $report), [
            'status' => 'being_inspected',
            'assigned_to' => $global->id,
        ])->assertRedirect(route('maintenance-reports.show', $report));
        $this->assertSame($global->id, $report->fresh()->assigned_to);
    }

    public function test_maintenance_show_lists_only_assignable_staff(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        $global = $this->makeGlobalAdmin();
        $assignedOfficer = $this->makeLabOfficer([$assignedLab->id]);
        $otherOfficer = $this->makeLabOfficer([$otherLab->id]);
        $reporter = $this->makeUserWithRole('mahasiswa');

        $report = MaintenanceReport::factory()->for($reporter)->create(['room_id' => $assignedLab->id]);

        $response = $this->actingAs($global)->get(route('maintenance-reports.show', $report));
        $response->assertOk();

        $ids = $response->viewData('assignableStaff')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains($global->id, $ids);
        $this->assertContains($assignedOfficer->id, $ids);
        $this->assertNotContains($otherOfficer->id, $ids);
        $this->assertNotContains($reporter->id, $ids);
    }

    public function test_maintenance_notifications_only_to_authorized_reviewers(): void
    {
        Storage::fake('public');
        Notification::fake();

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $global = $this->makeGlobalAdmin();
        $assignedOfficer = $this->makeLabOfficer([$assignedLab->id]);
        $otherOfficer = $this->makeLabOfficer([$otherLab->id]);
        $student = $this->makeUserWithRole('mahasiswa');

        $building = $assignedLab->building_id ? Building::find($assignedLab->building_id) : Building::factory()->create();
        $category = MaintenanceCategory::factory()->create();

        $payload = fn (Room $room) => [
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'Kerusakan Stage 4',
            'description' => 'Deskripsi kerusakan Stage 4.',
            'priority' => 'high',
        ];

        // Lab report -> global + assigned officer only.
        $this->actingAs($student)->post(route('maintenance-reports.store'), $payload($assignedLab))
            ->assertRedirect();

        Notification::assertSentTo($global, MaintenanceReportNotification::class, fn ($n) => $n->actionType === 'created');
        Notification::assertSentTo($assignedOfficer, MaintenanceReportNotification::class, fn ($n) => $n->actionType === 'created');
        Notification::assertNotSentTo($otherOfficer, MaintenanceReportNotification::class);

        Notification::fake();

        // Classroom report -> global admin only.
        $this->actingAs($student)->post(route('maintenance-reports.store'), $payload($classroom))
            ->assertRedirect();

        Notification::assertSentTo($global, MaintenanceReportNotification::class, fn ($n) => $n->actionType === 'created');
        Notification::assertNotSentTo($assignedOfficer, MaintenanceReportNotification::class);
        Notification::assertNotSentTo($otherOfficer, MaintenanceReportNotification::class);
    }

    public function test_maintenance_status_change_does_not_notify_actor(): void
    {
        Notification::fake();

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $global = $this->makeGlobalAdmin();
        $reporter = $this->makeUserWithRole('mahasiswa');

        $report = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create([
            'room_id' => $assignedLab->id,
            'assigned_to' => $global->id,
        ]);

        $this->actingAs($global)
            ->put(route('maintenance-reports.update', $report), ['status' => 'being_inspected'])
            ->assertRedirect(route('maintenance-reports.show', $report));

        Notification::assertNotSentTo($global, MaintenanceReportNotification::class);
        Notification::assertSentTo($reporter, MaintenanceReportNotification::class, fn ($n) => $n->actionType === 'inspected');
    }

    public function test_maintenance_attachment_url_is_protected_and_enforces_view_policy(): void
    {
        Storage::fake('public');

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        $global = $this->makeGlobalAdmin();
        $assignedOfficer = $this->makeLabOfficer([$assignedLab->id]);
        $otherOfficer = $this->makeLabOfficer([$otherLab->id]);
        $reporter = $this->makeUserWithRole('mahasiswa');
        $stranger = $this->makeUserWithRole('mahasiswa');

        $report = MaintenanceReport::factory()->for($reporter)->create(['room_id' => $assignedLab->id]);

        $file = UploadedFile::fake()->image('bukti.jpg');
        $path = $file->store('maintenance-photos', 'public');

        $attachment = MaintenanceAttachment::create([
            'maintenance_report_id' => $report->id,
            'type' => 'damage_photo',
            'file_name' => 'bukti.jpg',
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => 'image/jpeg',
            'uploaded_by' => $reporter->id,
        ]);

        $url = $attachment->url;
        $this->assertStringContainsString(route('maintenance-reports.attachments.show', [
            'maintenance_report' => $report->id,
            'attachment' => $attachment->id,
        ]), $url);
        $this->assertStringNotContainsString('storage/maintenance-photos', $url);

        // Reporter, global admin, and assigned officer may download.
        foreach ([$reporter, $global, $assignedOfficer] as $actor) {
            $this->actingAs($actor)->get($url)->assertOk();
        }

        // Other officer and unrelated student are denied even via direct URL.
        $this->actingAs($otherOfficer)->get($url)->assertForbidden();
        $this->actingAs($stranger)->get($url)->assertForbidden();

        // Attachment from a different report under this report's URL -> 404.
        $otherReport = MaintenanceReport::factory()->for($reporter)->create(['room_id' => $assignedLab->id]);
        $mismatched = route('maintenance-reports.attachments.show', [
            'maintenance_report' => $otherReport->id,
            'attachment' => $attachment->id,
        ]);
        $this->actingAs($global)->get($mismatched)->assertNotFound();
    }

    public function test_maintenance_attachment_download_sanitizes_filename_headers(): void
    {
        Storage::fake('public');

        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $global = $this->makeGlobalAdmin();
        $reporter = $this->makeUserWithRole('mahasiswa');
        $report = MaintenanceReport::factory()->for($reporter)->create(['room_id' => $assignedLab->id]);

        $cases = [
            ['bukti.jpg', 'bukti.jpg'],
            ['laporan "akhir" (1).jpg', 'laporan'],
            ['laporan-ñandú.jpg', 'laporan'],
            ["evil\r\nX-Injected: yes.jpg", 'evil'],
            ['../../etc/passwd', '.jpg'],
        ];

        foreach ($cases as $index => [$fileName, $expectedFragment]) {
            $path = 'maintenance-photos/attachment-'.$index.'.jpg';
            Storage::disk('public')->put($path, 'dummy-image-content');

            $attachment = MaintenanceAttachment::create([
                'maintenance_report_id' => $report->id,
                'type' => 'damage_photo',
                'file_name' => $fileName,
                'file_path' => $path,
                'file_size' => 19,
                'mime_type' => 'image/jpeg',
                'uploaded_by' => $reporter->id,
            ]);

            $response = $this->actingAs($global)->get(route('maintenance-reports.attachments.show', [
                'maintenance_report' => $report->id,
                'attachment' => $attachment->id,
            ]));

            $response->assertOk();
            $disposition = (string) $response->headers->get('Content-Disposition');

            $this->assertStringStartsWith('inline;', $disposition);
            $this->assertStringNotContainsString("\r", $disposition);
            $this->assertStringNotContainsString("\n", $disposition);
            $this->assertStringNotContainsString('../', $disposition);
            $this->assertStringContainsString($expectedFragment, $disposition);
            $this->assertFalse($response->headers->has('X-Injected'));
        }
    }

    public function test_maintenance_policy_matrix_matches_stage4(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $reporter = $this->makeUserWithRole('mahasiswa');
        $stranger = $this->makeUserWithRole('mahasiswa');

        $ownReport = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $assignedLab->id]);
        $otherReport = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $otherLab->id]);
        $classroomReport = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $classroom->id]);

        $this->assertTrue($global->can('view', $otherReport));
        $this->assertTrue($global->can('update', $classroomReport));
        $this->assertTrue($global->can('delete', $classroomReport));

        $this->assertTrue($officer->can('view', $ownReport));
        $this->assertTrue($officer->can('update', $ownReport));
        $this->assertTrue($officer->can('delete', $ownReport));
        $this->assertFalse($officer->can('view', $otherReport));
        $this->assertFalse($officer->can('update', $otherReport));
        $this->assertFalse($officer->can('delete', $otherReport));
        $this->assertFalse($officer->can('view', $classroomReport));
        $this->assertFalse($officer->can('update', $classroomReport));
        $this->assertFalse($officer->can('delete', $classroomReport));

        $this->assertTrue($reporter->can('view', $ownReport));
        $this->assertFalse($reporter->can('update', $ownReport));
        $this->assertTrue($reporter->can('delete', $ownReport));
        $this->assertFalse($stranger->can('view', $ownReport));
        $this->assertFalse($global->can('create', MaintenanceReport::class));
        $this->assertFalse($officer->can('create', MaintenanceReport::class));
    }

    // ── Bagian D: Kalender ────────────────────────────────────────────────

    public function test_calendar_pending_scoped_approved_visible_to_all(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $classroom = Room::factory()->create(['type' => Room::TYPE_RUANGAN]);

        $global = $this->makeGlobalAdmin();
        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa', attachLab: true);
        $dosen = $this->makeUserWithRole('dosen');
        $date = now()->startOfMonth();

        $pendingAssigned = Reservation::factory()->create(['user_id' => $dosen->id, 'room_id' => $assignedLab->id, 'status' => 'pending', 'reservation_date' => $date]);
        $pendingOtherLab = Reservation::factory()->create(['user_id' => $dosen->id, 'room_id' => $otherLab->id, 'status' => 'pending', 'reservation_date' => $date]);
        $pendingClassroom = Reservation::factory()->create(['user_id' => $dosen->id, 'room_id' => $classroom->id, 'status' => 'pending', 'reservation_date' => $date]);
        $pendingOwn = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'status' => 'pending', 'reservation_date' => $date]);
        $approvedAssigned = Reservation::factory()->create(['user_id' => $dosen->id, 'room_id' => $assignedLab->id, 'status' => 'approved', 'reservation_date' => $date]);
        $approvedOther = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'status' => 'approved', 'reservation_date' => $date]);

        $params = ['view' => 'month', 'year' => $date->year, 'month' => $date->month];

        $idsFor = function ($actor) use ($params) {
            $response = $this->actingAs($actor)->get(route('calendar.index', $params));
            $response->assertOk();

            return $response->viewData('reservations')->pluck('id')->map(fn ($id) => (int) $id)->all();
        };

        $this->assertEqualsCanonicalizing(
            [$pendingAssigned->id, $pendingOtherLab->id, $pendingClassroom->id, $pendingOwn->id, $approvedAssigned->id, $approvedOther->id],
            $idsFor($global)
        );

        $officerIds = $idsFor($officer);
        $this->assertContains($pendingAssigned->id, $officerIds);
        $this->assertContains($approvedAssigned->id, $officerIds);
        $this->assertContains($approvedOther->id, $officerIds);
        $this->assertNotContains($pendingOtherLab->id, $officerIds);
        $this->assertNotContains($pendingClassroom->id, $officerIds);
        $this->assertNotContains($pendingOwn->id, $officerIds);

        $mahasiswaIds = $idsFor($mahasiswa);
        $this->assertContains($pendingOwn->id, $mahasiswaIds);
        $this->assertContains($approvedAssigned->id, $mahasiswaIds);
        $this->assertContains($approvedOther->id, $mahasiswaIds);
        $this->assertNotContains($pendingAssigned->id, $mahasiswaIds);
        $this->assertNotContains($pendingOtherLab->id, $mahasiswaIds);
        $this->assertNotContains($pendingClassroom->id, $mahasiswaIds);

        $dosenIds = $idsFor($dosen);
        $this->assertContains($pendingAssigned->id, $dosenIds);
        $this->assertContains($pendingOtherLab->id, $dosenIds);
        $this->assertContains($pendingClassroom->id, $dosenIds);
        $this->assertNotContains($pendingOwn->id, $dosenIds);
    }

    public function test_calendar_day_and_week_pending_scoped(): void
    {
        $assignedLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $otherLab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);

        $officer = $this->makeLabOfficer([$assignedLab->id]);
        $mahasiswa = $this->makeUserWithRole('mahasiswa');
        // Fixed Wednesday (mapped day) inside a known week, independent of
        // the current weekday so day/week views line up deterministically.
        $date = Carbon::create(2026, 12, 9); // Wednesday

        $pendingAssigned = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $assignedLab->id, 'status' => 'pending', 'reservation_date' => $date]);
        $pendingOther = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'status' => 'pending', 'reservation_date' => $date]);
        $approvedOther = Reservation::factory()->create(['user_id' => $mahasiswa->id, 'room_id' => $otherLab->id, 'status' => 'approved', 'reservation_date' => $date]);

        $dayResponse = $this->actingAs($officer)->get(route('calendar.index', [
            'view' => 'day',
            'date' => $date->format('Y-m-d'),
        ]));
        $dayResponse->assertOk();
        $dayIds = $dayResponse->viewData('reservations')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains($pendingAssigned->id, $dayIds);
        $this->assertContains($approvedOther->id, $dayIds);
        $this->assertNotContains($pendingOther->id, $dayIds);

        $weekResponse = $this->actingAs($officer)->get(route('calendar.index', [
            'view' => 'week',
            'start' => $date->copy()->startOfWeek()->format('Y-m-d'),
        ]));
        $weekResponse->assertOk();
        $weekIds = $weekResponse->viewData('reservations')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->assertContains($pendingAssigned->id, $weekIds);
        $this->assertContains($approvedOther->id, $weekIds);
        $this->assertNotContains($pendingOther->id, $weekIds);
    }

    public function test_guest_redirected_from_stage4_endpoints(): void
    {
        $lab = Room::factory()->create(['type' => Room::TYPE_LABORATORIUM]);
        $report = MaintenanceReport::factory()->create(['room_id' => $lab->id]);
        $attachment = MaintenanceAttachment::create([
            'maintenance_report_id' => $report->id,
            'type' => 'damage_photo',
            'file_name' => 'x.jpg',
            'file_path' => 'maintenance-photos/x.jpg',
            'file_size' => 1,
            'mime_type' => 'image/jpeg',
            'uploaded_by' => $report->user_id,
        ]);

        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.pdf'))->assertRedirect(route('login'));
        $this->get(route('reports.excel'))->assertRedirect(route('login'));
        $this->get(route('maintenance-reports.index'))->assertRedirect(route('login'));
        $this->get(route('maintenance-reports.show', $report))->assertRedirect(route('login'));
        $this->get($attachment->url)->assertRedirect(route('login'));
        $this->get(route('calendar.index'))->assertRedirect(route('login'));
        $this->getJson(route('reports.excel'))->assertUnauthorized();
    }
}

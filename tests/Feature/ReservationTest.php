<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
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

    private function makeMahasiswa(): User
    {
        return User::factory()->state(['role_id' => 3])->create();
    }

    // ── guest ─────────────────────────────────────────────────────────────
    public function test_guest_redirected_from_reservations(): void
    {
        $this->get(route('reservations.index'))->assertRedirect(route('login'));
    }

    // ── listing ───────────────────────────────────────────────────────────
    public function test_any_authenticated_user_can_list_reservations(): void
    {
        Reservation::factory()->count(5)->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('reservations.index'))
            ->assertOk()
            ->assertViewIs('reservations.index');
    }

    // ── create ────────────────────────────────────────────────────────────
    public function test_reservation_create_page_renders_old_input_safely(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeMahasiswa();

        $response = $this->actingAs($user)
            ->withSession(['_old_input' => [
                'room_id' => $room->id,
                'reservation_date' => '2099-12-30',
                'start_time' => '08:00',
                'end_time' => '10:00',
                'participant_count' => 20,
                'purpose' => "Kajian kitab \"Al-'Aqidah\"\nbaris dua",
            ]])
            ->get(route('reservations.create'));

        $response->assertOk()
            ->assertViewIs('reservations.create')
            ->assertDontSee(':value="old(', false)
            ->assertDontSee("purpose: '", false)
            ->assertSee("return this.purpose || '';", false)
            ->assertSee('Al-\'Aqidah', false);
    }

    public function test_student_can_submit_valid_reservation(): void
    {
        $room = Room::factory()->create(['capacity' => 50]);
        $user = $this->makeMahasiswa();
        $futureDate = Carbon::now()->addDays(30)->format('Y-m-d');

        $data = [
            'room_id' => $room->id,
            'reservation_date' => $futureDate,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'purpose' => 'Seminar nasional',
            'participant_count' => 30,
        ];

        $this->actingAs($user)
            ->post(route('reservations.store'), $data)
            ->assertRedirect(route('reservations.index'))
            ->assertSessionHas('success');

        $reservation = Reservation::where('user_id', $user->id)->first();
        $this->assertSame('pending', $reservation->status);
        $this->assertNotNull($reservation->expire_at);
    }

    public function test_reservation_creation_fails_when_past_date(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeMahasiswa();

        $data = [
            'room_id' => $room->id,
            'reservation_date' => '2020-01-01',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'purpose' => 'Test',
            'participant_count' => 10,
        ];

        $this->actingAs($user)
            ->post(route('reservations.store'), $data)
            ->assertSessionHasErrors('reservation_date');
    }

    public function test_reservation_fails_when_room_inactive(): void
    {
        $room = Room::factory()->create(['is_active' => false]);
        $user = $this->makeMahasiswa();
        $futureDate = Carbon::now()->addDays(30)->format('Y-m-d');

        $data = [
            'room_id' => $room->id,
            'reservation_date' => $futureDate,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'purpose' => 'Test',
            'participant_count' => 5,
        ];

        $response = $this->actingAs($user)
            ->post(route('reservations.store'), $data);
        // Room inactive → lockForUpdate finds room but is_active=false triggers rollback
        $response->assertSessionHasErrors('room_id');
    }

    public function test_reservation_fails_when_exceeds_capacity(): void
    {
        $room = Room::factory()->create(['capacity' => 10]);
        $user = $this->makeMahasiswa();
        $futureDate = Carbon::now()->addDays(30)->format('Y-m-d');

        $data = [
            'room_id' => $room->id,
            'reservation_date' => $futureDate,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'purpose' => 'Test',
            'participant_count' => 50,
        ];

        $this->actingAs($user)
            ->post(route('reservations.store'), $data)
            ->assertSessionHasErrors('participant_count');
    }

    public function test_reservation_rejected_on_holiday(): void
    {
        $holidayDate = Carbon::now()->addDays(30)->format('Y-m-d');
        Holiday::create(['date' => $holidayDate, 'name' => 'Hari Raya']);
        $room = Room::factory()->create();
        $user = $this->makeMahasiswa();

        $data = [
            'room_id' => $room->id,
            'reservation_date' => $holidayDate,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'purpose' => 'Test',
            'participant_count' => 5,
        ];

        $this->actingAs($user)
            ->post(route('reservations.store'), $data)
            ->assertSessionHasErrors('reservation_date');
    }

    public function test_conflicting_reservation_rejected(): void
    {
        $room = Room::factory()->create();
        $futureDate = Carbon::now()->addDays(30)->format('Y-m-d');
        Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => $futureDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'status' => 'approved',
        ]);
        $user = $this->makeMahasiswa();

        $data = [
            'room_id' => $room->id,
            'reservation_date' => $futureDate,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'purpose' => 'Meeting',
            'participant_count' => 5,
        ];

        $response = $this->actingAs($user)
            ->post(route('reservations.store'), $data);
        // Conflict detection adds 'time' error
        $response->assertSessionHasErrors('time');
    }

    public function test_non_conflicting_reservation_accepted(): void
    {
        $room = Room::factory()->create();
        $futureDate = Carbon::now()->addDays(30)->format('Y-m-d');
        Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => $futureDate,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'status' => 'approved',
        ]);
        $user = $this->makeMahasiswa();

        $data = [
            'room_id' => $room->id,
            'reservation_date' => $futureDate,
            'start_time' => '11:00',
            'end_time' => '13:00',
            'purpose' => 'Seminar',
            'participant_count' => 10,
        ];

        $this->actingAs($user)
            ->post(route('reservations.store'), $data)
            ->assertRedirect(route('reservations.index'));
    }

    public function test_schedule_conflict_blocks_reservation(): void
    {
        $room = Room::factory()->create();
        // Find a Monday in the near future for the schedule
        $monday = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');
        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'senin',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'effective_start_date' => $monday,
            'effective_end_date' => Carbon::parse($monday)->addMonths(2)->format('Y-m-d'),
            'is_active' => true,
        ]);
        $user = $this->makeMahasiswa();

        $data = [
            'room_id' => $room->id,
            'reservation_date' => $monday,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'purpose' => 'Test',
            'participant_count' => 5,
        ];

        $response = $this->actingAs($user)
            ->post(route('reservations.store'), $data);
        $response->assertSessionHasErrors('time');
    }

    // ── approval / rejection ─────────────────────────────────────────────
    public function test_admin_can_approve_reservation(): void
    {
        $reservation = Reservation::factory()->create(['status' => 'pending']);
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->put(route('reservations.update', $reservation), ['status' => 'approved'])
            ->assertRedirect(route('reservations.index'));

        $reservation->refresh();
        $this->assertSame('approved', $reservation->status);
    }

    public function test_admin_can_reject_reservation_with_reason(): void
    {
        $reservation = Reservation::factory()->create(['status' => 'pending']);
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->put(route('reservations.update', $reservation), ['status' => 'rejected', 'rejection_reason' => 'Ruangan tidak tersedia'])
            ->assertRedirect(route('reservations.index'));

        $reservation->refresh();
        $this->assertSame('rejected', $reservation->status);
        $this->assertSame('Ruangan tidak tersedia', $reservation->rejection_reason);
    }

    public function test_non_admin_cannot_approve_reservation(): void
    {
        $reservation = Reservation::factory()->create(['status' => 'pending']);
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->put(route('reservations.update', $reservation), ['status' => 'approved'])
            ->assertStatus(403);
    }

    // ── cancellation ──────────────────────────────────────────────────────
    public function test_owner_can_cancel_own_pending_reservation(): void
    {
        $reservation = Reservation::factory()->create(['status' => 'pending', 'user_id' => auth()->id() ?? 1]);
        $user = $reservation->user;

        $this->actingAs($user)
            ->put(route('reservations.update', $reservation), ['status' => 'cancelled'])
            ->assertRedirect(route('reservations.index'));

        $reservation->refresh();
        $this->assertSame('cancelled', $reservation->status);
    }

    // ── audit log ─────────────────────────────────────────────────────────
    public function test_approving_reservation_creates_log(): void
    {
        $reservation = Reservation::factory()->create(['status' => 'pending']);
        $user = $this->makeAdmin();

        $this->actingAs($user)
            ->put(route('reservations.update', $reservation), ['status' => 'approved']);

        $this->assertDatabaseHas('reservation_logs', [
            'reservation_id' => $reservation->id,
            'action' => 'approved',
        ]);
    }

    // ── admin authorization ────────────────────────────────────────
    public function test_admin_can_process_assigned_lab_reservation(): void
    {
        $petugas = $this->makePetugasLab();
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($lab);
        $reservation = Reservation::factory()->create(['room_id' => $lab->id, 'status' => 'pending']);

        $this->assertTrue($petugas->can('update', $reservation));
    }

    public function test_admin_can_process_any_reservation(): void
    {
        $admin = $this->makeAdmin();
        $otherRoom = Room::factory()->create();
        $reservation = Reservation::factory()->create(['room_id' => $otherRoom->id, 'status' => 'pending']);

        $this->assertTrue($admin->can('update', $reservation));
    }

    // ── scoping daftar & detail reservasi ────────────────────────────────
    public function test_student_only_sees_own_reservations(): void
    {
        $studentA = $this->makeMahasiswa();
        $studentB = $this->makeMahasiswa();
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $studentA->id,
            'room_id' => $room->id,
            'purpose' => 'Reservasi milik A',
        ]);
        Reservation::factory()->create([
            'user_id' => $studentB->id,
            'room_id' => $room->id,
            'purpose' => 'Reservasi milik B',
        ]);

        $response = $this->actingAs($studentA)
            ->get(route('reservations.index'));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('reservations')->total());
        $response->assertSee($studentA->name);
        $response->assertDontSee($studentB->name);
    }

    public function test_dosen_only_sees_own_reservations(): void
    {
        $dosen = User::factory()->create([
            'role_id' => Role::where('slug', 'dosen')->firstOrFail()->id,
        ]);
        $otherDosen = User::factory()->create([
            'role_id' => Role::where('slug', 'dosen')->firstOrFail()->id,
        ]);
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $dosen->id,
            'room_id' => $room->id,
            'purpose' => 'Reservasi dosen sendiri',
        ]);
        Reservation::factory()->create([
            'user_id' => $otherDosen->id,
            'room_id' => $room->id,
            'purpose' => 'Reservasi dosen lain',
        ]);

        $response = $this->actingAs($dosen)
            ->get(route('reservations.index'));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('reservations')->total());
        $response->assertSee($dosen->name);
        $response->assertDontSee($otherDosen->name);
    }

    public function test_admin_can_see_all_reservations(): void
    {
        $admin = $this->makeAdmin();
        $room = Room::factory()->create();

        Reservation::factory()->count(3)->create(['room_id' => $room->id]);

        $response = $this->actingAs($admin)
            ->get(route('reservations.index'));

        $response->assertOk();
        $this->assertSame(3, $response->viewData('reservations')->total());
    }

    public function test_lab_officer_only_sees_assigned_lab_reservations(): void
    {
        $petugas = $this->makePetugasLab();
        $assignedLab = Room::factory()->create(['type' => 'laboratorium', 'name' => 'Lab Ditugaskan']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium', 'name' => 'Lab Lain']);
        $petugas->assignedLabs()->attach($assignedLab->id);

        Reservation::factory()->create([
            'room_id' => $assignedLab->id,
            'purpose' => 'Reservasi lab saya',
        ]);
        Reservation::factory()->create([
            'room_id' => $otherLab->id,
            'purpose' => 'Reservasi lab lain',
        ]);

        $response = $this->actingAs($petugas)
            ->get(route('reservations.index'));

        $response->assertOk();
        $this->assertSame(1, $response->viewData('reservations')->total());
        $response->assertSee('Lab Ditugaskan');
        $response->assertDontSee('Lab Lain');
    }

    public function test_student_cannot_view_other_student_reservation_detail(): void
    {
        $owner = $this->makeMahasiswa();
        $viewer = $this->makeMahasiswa();
        $reservation = Reservation::factory()->create([
            'user_id' => $owner->id,
            'status' => 'rejected',
            'rejection_reason' => 'Ruangan sedang dipakai',
        ]);

        $this->actingAs($viewer)
            ->get(route('reservations.show', $reservation))
            ->assertForbidden();
    }

    public function test_owner_can_view_own_rejected_reservation_detail_read_only(): void
    {
        $owner = $this->makeMahasiswa();
        $reservation = Reservation::factory()->create([
            'user_id' => $owner->id,
            'status' => 'rejected',
            'rejection_reason' => 'Ruangan sedang dipakai',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('reservations.show', $reservation));

        $response->assertOk();
        $response->assertSee('Ditolak');
        $response->assertSee('Ruangan sedang dipakai');
        $response->assertDontSee('name="status" value="approved"', false);
        $response->assertDontSee('name="status" value="rejected"', false);
        $response->assertDontSee('name="status" value="cancelled"', false);
    }

    public function test_dosen_cannot_view_other_users_reservation_detail(): void
    {
        $dosen = User::factory()->create([
            'role_id' => Role::where('slug', 'dosen')->firstOrFail()->id,
        ]);
        $student = $this->makeMahasiswa();
        $reservation = Reservation::factory()->create(['user_id' => $student->id]);

        $this->actingAs($dosen)
            ->get(route('reservations.show', $reservation))
            ->assertForbidden();
    }

    public function test_lab_officer_can_view_assigned_lab_reservation_but_not_other_lab(): void
    {
        $petugas = $this->makePetugasLab();
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($assignedLab->id);

        $assignedReservation = Reservation::factory()->create(['room_id' => $assignedLab->id]);
        $otherReservation = Reservation::factory()->create(['room_id' => $otherLab->id]);

        $this->actingAs($petugas)
            ->get(route('reservations.show', $assignedReservation))
            ->assertOk();

        $this->actingAs($petugas)
            ->get(route('reservations.show', $otherReservation))
            ->assertForbidden();
    }

    public function test_admin_can_view_any_reservation_detail(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create();

        $this->actingAs($admin)
            ->get(route('reservations.show', $reservation))
            ->assertOk();
    }

    public function test_lab_officer_can_process_assigned_lab_reservation(): void
    {
        $petugas = $this->makePetugasLab();
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($assignedLab->id);
        $reservation = Reservation::factory()->create([
            'room_id' => $assignedLab->id,
            'status' => 'pending',
        ]);

        $this->actingAs($petugas)
            ->put(route('reservations.update', $reservation), ['status' => 'approved'])
            ->assertRedirect(route('reservations.index'));

        $this->assertSame('approved', $reservation->fresh()->status);
    }

    public function test_lab_officer_cannot_process_other_lab_reservation(): void
    {
        $petugas = $this->makePetugasLab();
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($assignedLab->id);
        $reservation = Reservation::factory()->create([
            'room_id' => $otherLab->id,
            'status' => 'pending',
        ]);

        $this->actingAs($petugas)
            ->put(route('reservations.update', $reservation), ['status' => 'approved'])
            ->assertForbidden();
    }

    // ── form structure: edit page ─────────────────────────────────────

    public function test_edit_page_renders_approve_form_with_csrf_and_put_method(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.edit', $reservation));

        $response->assertOk();
        $html = $response->getContent();

        // Must contain a form with CSRF token and PUT method spoofing
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="_method"', $html);
        $this->assertStringContainsString('value="PUT"', $html);

        // Approve form must send status=approved
        $this->assertStringContainsString('name="status" value="approved"', $html);
    }

    public function test_edit_page_renders_reject_form_with_rejection_reason_input(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.edit', $reservation));

        $html = $response->getContent();

        // Reject form must have status=rejected
        $this->assertStringContainsString('name="status" value="rejected"', $html);
        // And a rejection_reason input
        $this->assertStringContainsString('name="rejection_reason"', $html);
    }

    public function test_edit_page_renders_cancel_form_with_correct_status(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.edit', $reservation));

        $html = $response->getContent();

        $this->assertStringContainsString('name="status" value="cancelled"', $html);
    }

    public function test_edit_page_has_no_nested_forms(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.edit', $reservation));

        $html = $response->getContent();

        // Count <form open tags vs </form> close tags — must be equal (no nesting)
        $openCount = substr_count($html, '<form');
        $closeCount = substr_count($html, '</form>');
        $this->assertSame($openCount, $closeCount, "Found $openCount <form> openers but $closeCount </form> closers");
    }

    public function test_edit_page_approved_reservation_shows_only_cancel(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'approved']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.edit', $reservation));

        $html = $response->getContent();

        // No approve button for already-approved
        $this->assertStringNotContainsString('name="status" value="approved"', $html);
        // No reject form for already-approved
        $this->assertStringNotContainsString('name="status" value="rejected"', $html);
        // Cancel still available
        $this->assertStringContainsString('name="status" value="cancelled"', $html);
    }

    // ── form structure: show page ─────────────────────────────────────

    public function test_show_page_approve_form_has_csrf_and_put_method(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.show', $reservation));

        $html = $response->getContent();

        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="_method"', $html);
        $this->assertStringContainsString('value="PUT"', $html);
        $this->assertStringContainsString('name="status" value="approved"', $html);
    }

    public function test_show_page_reject_form_has_rejection_reason_input(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.show', $reservation));

        $html = $response->getContent();

        $this->assertStringContainsString('name="status" value="rejected"', $html);
        $this->assertStringContainsString('name="rejection_reason"', $html);
    }

    public function test_show_page_has_no_duplicate_status_inputs_in_single_form(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.show', $reservation));

        $html = $response->getContent();

        // Each status value should appear exactly once as a hidden input
        $approvedCount = substr_count($html, 'name="status" value="approved"');
        $rejectedCount = substr_count($html, 'name="status" value="rejected"');
        $cancelledCount = substr_count($html, 'name="status" value="cancelled"');

        $this->assertSame(1, $approvedCount, "Expected 1 approve form, found $approvedCount");
        $this->assertSame(1, $rejectedCount, "Expected 1 reject form, found $rejectedCount");
        $this->assertSame(1, $cancelledCount, "Expected 1 cancel form, found $cancelledCount");
    }

    public function test_show_page_has_no_nested_forms(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->get(route('reservations.show', $reservation));

        $html = $response->getContent();

        $openCount = substr_count($html, '<form');
        $closeCount = substr_count($html, '</form>');
        $this->assertSame($openCount, $closeCount);
    }

    // ── form submission end-to-end ───────────────────────────────────

    public function test_admin_approves_via_put_request_status_field(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)
            ->put(route('reservations.update', $reservation), ['status' => 'approved'])
            ->assertRedirect(route('reservations.index'));

        $this->assertSame('approved', $reservation->fresh()->status);
        $this->assertDatabaseHas('reservation_logs', [
            'reservation_id' => $reservation->id,
            'action' => 'approved',
        ]);
    }

    public function test_admin_rejects_with_reason_via_put_request(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)
            ->put(route('reservations.update', $reservation), [
                'status' => 'rejected',
                'rejection_reason' => 'Jadwal konflik dengan kegiatan lain',
            ])
            ->assertRedirect(route('reservations.index'));

        $fresh = $reservation->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('Jadwal konflik dengan kegiatan lain', $fresh->rejection_reason);
    }

    public function test_rejection_requires_rejection_reason(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)
            ->put(route('reservations.update', $reservation), ['status' => 'rejected'])
            ->assertRedirect(); // redirects back with errors

        // Status must NOT change
        $this->assertSame('pending', $reservation->fresh()->status);
    }

    public function test_admin_cancels_via_put_request(): void
    {
        $admin = $this->makeAdmin();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $this->actingAs($admin)
            ->put(route('reservations.update', $reservation), ['status' => 'cancelled'])
            ->assertRedirect(route('reservations.index'));

        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_student_cannot_approve_reservation(): void
    {
        $student = $this->makeMahasiswa();
        $reservation = Reservation::factory()->create(['status' => 'pending']);

        $this->actingAs($student)
            ->put(route('reservations.update', $reservation), ['status' => 'approved'])
            ->assertStatus(403);
    }

    public function test_dosen_cannot_approve_unassigned_reservation(): void
    {
        $dosen = User::factory()->create(['role_id' => Role::where('slug', 'dosen')->first()->id]);
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'status' => 'pending',
            'user_id' => $dosen->id,
        ]);

        $this->actingAs($dosen)
            ->put(route('reservations.update', $reservation), ['status' => 'approved'])
            ->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ReservationOneHourCutoffTest extends TestCase
{
    use RefreshDatabase;

    private const CUTOFF_ERROR = 'Reservasi harus diajukan minimal 1 jam sebelum jam mulai. Jam mulai yang dipilih terlalu dekat dengan waktu sekarang atau sudah lewat.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    private function travelToJakarta(string $dateTime): void
    {
        $this->travelTo(Carbon::createFromFormat('Y-m-d H:i:s', $dateTime, 'Asia/Jakarta'));
    }

    private function makeUser(string $roleSlug): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $roleSlug)->firstOrFail()->id,
            'is_active' => true,
            'is_verified' => true,
            'has_password' => true,
            'must_change_password' => false,
        ]);
    }

    private function makeRoom(): Room
    {
        return Room::factory()->create([
            'capacity' => 40,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function reservationPayload(Room $room, array $overrides = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'reservation_date' => '2027-06-09',
            'start_time' => '11:00',
            'end_time' => '13:00',
            'purpose' => 'Kegiatan uji cutoff satu jam',
            'participant_count' => 10,
        ], $overrides);
    }

    private function assertCutoffRejected(TestResponse $response, string $date, string $startTime): void
    {
        $response->assertRedirect()
            ->assertSessionHasErrors(['start_time' => self::CUTOFF_ERROR])
            ->assertSessionHasInput('reservation_date', $date)
            ->assertSessionHasInput('start_time', $startTime);

        $this->assertDatabaseCount('reservations', 0);
    }

    private function assertReservationAccepted(TestResponse $response, User $user, string $date, string $startTime): void
    {
        $response->assertRedirect(route('reservations.index'))
            ->assertSessionHasNoErrors();

        $reservation = Reservation::where('user_id', $user->id)->sole();

        $this->assertSame($date, $reservation->reservation_date->format('Y-m-d'));
        $this->assertSame($startTime, $reservation->start_time);
        $this->assertSame('pending', $reservation->status);
    }

    public function test_accepts_submission_two_hours_before_start(): void
    {
        $this->travelToJakarta('2027-06-09 08:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-06-09', '10:00');
    }

    public function test_accepts_submission_ninety_minutes_before_start(): void
    {
        $this->travelToJakarta('2027-06-09 08:30:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-06-09', '10:00');
    }

    public function test_accepts_submission_exactly_one_hour_before_start(): void
    {
        $this->travelToJakarta('2027-06-09 09:00:30');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-06-09', '10:00');
    }

    public function test_rejects_submission_fifty_nine_minutes_before_start(): void
    {
        $this->travelToJakarta('2027-06-09 09:01:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertCutoffRejected($response, '2027-06-09', '10:00');
    }

    public function test_rejects_submission_thirty_minutes_before_start(): void
    {
        $this->travelToJakarta('2027-06-09 09:30:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertCutoffRejected($response, '2027-06-09', '10:00');
    }

    public function test_rejects_submission_when_start_time_has_passed(): void
    {
        $this->travelToJakarta('2027-06-09 10:30:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertCutoffRejected($response, '2027-06-09', '10:00');
    }

    public function test_accepts_same_day_reservation_more_than_one_hour_ahead(): void
    {
        $this->travelToJakarta('2027-06-09 08:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '20:00',
            'end_time' => '22:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-06-09', '20:00');
    }

    public function test_accepts_next_day_midnight_reservation_when_earlier_than_now_time(): void
    {
        $this->travelToJakarta('2027-06-09 10:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-06-10',
            'start_time' => '00:00',
            'end_time' => '02:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-06-10', '00:00');
    }

    public function test_rejects_same_day_start_when_cutoff_crosses_midnight(): void
    {
        $this->travelToJakarta('2027-06-09 23:30:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '23:00',
            'end_time' => '23:59',
        ]));

        $this->assertCutoffRejected($response, '2027-06-09', '23:00');
    }

    public function test_rejects_next_day_midnight_reservation_less_than_one_hour_away(): void
    {
        $this->travelToJakarta('2027-06-09 23:30:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-06-10',
            'start_time' => '00:00',
            'end_time' => '02:00',
        ]));

        $this->assertCutoffRejected($response, '2027-06-10', '00:00');
    }

    public function test_accepts_next_day_midnight_reservation_exactly_one_hour_away(): void
    {
        $this->travelToJakarta('2027-06-09 23:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-06-10',
            'start_time' => '00:00',
            'end_time' => '02:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-06-10', '00:00');
    }

    public function test_accepts_next_month_midnight_reservation_exactly_one_hour_away(): void
    {
        $this->travelToJakarta('2027-01-31 23:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-02-01',
            'start_time' => '00:00',
            'end_time' => '02:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-02-01', '00:00');
    }

    public function test_rejects_next_month_midnight_reservation_less_than_one_hour_away(): void
    {
        $this->travelToJakarta('2027-01-31 23:30:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-02-01',
            'start_time' => '00:00',
            'end_time' => '02:00',
        ]));

        $this->assertCutoffRejected($response, '2027-02-01', '00:00');
    }

    public function test_converts_cutoff_calculation_to_asia_jakarta_timezone(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $nowInUtc = Carbon::create(2027, 6, 9, 3, 0, 0, 'UTC');

        $this->assertTrue(Reservation::isWithinSubmissionWindow('2027-06-09', '11:00', $nowInUtc));
        $this->assertFalse(Reservation::isWithinSubmissionWindow('2027-06-09', '10:59', $nowInUtc));
        $this->assertSame('11:00', Reservation::earliestStartForDate('2027-06-09', $nowInUtc));
        $this->assertNull(Reservation::earliestStartForDate('2027-06-10', $nowInUtc));
    }

    public function test_rejects_manipulated_request_time_fields(): void
    {
        $this->travelToJakarta('2027-06-09 09:30:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
            'now' => '2027-06-09 07:00:00',
            'server_time' => '2027-06-09 07:00:00',
            'cutoff_now_minutes' => '07:00',
            'is_within_submission_window' => true,
        ]));

        $this->assertCutoffRejected($response, '2027-06-09', '10:00');
    }

    public function test_quick_reservation_prefill_for_today_submits_at_one_hour_boundary(): void
    {
        $this->travelToJakarta('2027-06-09 10:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $this->actingAs($student)
            ->get(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-06-09',
            ]))
            ->assertOk()
            ->assertViewHas('prefillRoomId', $room->id)
            ->assertViewHas('prefillDate', '2027-06-09');

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-06-09',
            'start_time' => '11:00',
            'end_time' => '13:00',
        ]));

        $this->assertReservationAccepted($response, $student, '2027-06-09', '11:00');
    }

    public function test_create_form_shows_one_hour_cutoff_guidance_and_dynamic_min_binding(): void
    {
        $this->travelToJakarta('2027-06-09 10:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->get(route('reservations.create', [
            'room_id' => $room->id,
            'reservation_date' => '2027-06-09',
        ]));

        $response->assertOk()
            ->assertViewHas('todayMinStart', '11:00')
            ->assertViewHas('cutoffNowMinutes', '10:00')
            ->assertSee('Pengajuan paling lambat')
            ->assertSee('1 jam')
            ->assertSee('Untuk hari ini, jam mulai minimal pukul')
            ->assertSee('Tidak ada jam mulai yang valid untuk hari ini')
            ->assertDontSee('H-1')
            ->assertSee(':min="startTimeMin"', false);
    }

    public function test_today_min_start_is_null_when_cutoff_crosses_midnight(): void
    {
        $this->travelToJakarta('2027-06-09 23:00:00');
        $student = $this->makeUser('mahasiswa');

        $response = $this->actingAs($student)->get(route('reservations.create'));

        $response->assertOk()
            ->assertViewHas('todayMinStart', null)
            ->assertViewHas('cutoffNowMinutes', '23:00');
    }

    public function test_accepts_lecturer_submission_at_one_hour_boundary(): void
    {
        $this->travelToJakarta('2027-06-09 09:00:00');
        $lecturer = $this->makeUser('dosen');
        $room = $this->makeRoom();

        $response = $this->actingAs($lecturer)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertReservationAccepted($response, $lecturer, '2027-06-09', '10:00');
    }

    public function test_rejects_lecturer_submission_below_one_hour_cutoff(): void
    {
        $this->travelToJakarta('2027-06-09 09:01:00');
        $lecturer = $this->makeUser('dosen');
        $room = $this->makeRoom();

        $response = $this->actingAs($lecturer)->post(route('reservations.store'), $this->reservationPayload($room, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]));

        $this->assertCutoffRejected($response, '2027-06-09', '10:00');
    }

    public function test_past_date_is_still_rejected_before_cutoff_check(): void
    {
        $this->travelToJakarta('2027-06-09 10:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-06-08',
            'start_time' => '23:00',
            'end_time' => '23:59',
        ]));

        $response->assertRedirect()
            ->assertSessionHasErrors(['reservation_date' => 'Tanggal reservasi tidak boleh di masa lalu.'])
            ->assertSessionHasInput('reservation_date', '2027-06-08');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_holiday_is_still_rejected_when_cutoff_is_satisfied(): void
    {
        $this->travelToJakarta('2027-06-09 10:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();
        Holiday::create(['date' => '2027-06-10', 'name' => 'Libur Uji Cutoff']);

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-06-10',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]));

        $response->assertRedirect()
            ->assertSessionHasErrors(['reservation_date' => 'Tanggal tersebut merupakan hari libur kampus. Reservasi tidak dapat diajukan.']);

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_schedule_conflict_is_still_rejected_when_cutoff_is_satisfied(): void
    {
        $this->travelToJakarta('2027-06-09 10:00:00');
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'kamis',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'effective_start_date' => '2027-01-01',
            'effective_end_date' => '2027-12-31',
            'is_active' => true,
        ]);

        $response = $this->actingAs($student)->post(route('reservations.store'), $this->reservationPayload($room, [
            'reservation_date' => '2027-06-10',
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]));

        $response->assertRedirect()
            ->assertSessionHasErrors(['time' => 'Ruangan sedang tidak tersedia pada waktu yang dipilih. Terdapat jadwal kuliah yang bertabrakan.']);

        $this->assertDatabaseCount('reservations', 0);
    }
}

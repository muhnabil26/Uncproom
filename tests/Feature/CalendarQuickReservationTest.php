<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use App\Notifications\ReservationNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CalendarQuickReservationTest extends TestCase
{
    use RefreshDatabase;

    private const TODAY = '2027-06-09';

    private const WEEK_START = '2027-06-07';

    private const FUTURE_DATE = '2027-06-10';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->travelTo(Carbon::create(2027, 6, 9, 10, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeRoom(array $attributes = []): Room
    {
        return Room::factory()->create(array_merge([
            'name' => 'Ruang Quick Reserve',
            'type' => Room::TYPE_RUANGAN,
            'capacity' => 40,
            'is_active' => true,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function calendarResponse(User $user, array $query): TestResponse
    {
        return $this->actingAs($user)
            ->get(route('calendar.index', $query))
            ->assertOk()
            ->assertViewIs('calendar.index');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function reservationPayload(Room|int $room, array $overrides = []): array
    {
        return array_merge([
            'room_id' => $room instanceof Room ? $room->id : $room,
            'reservation_date' => self::FUTURE_DATE,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'purpose' => 'Kegiatan uji quick reservation',
            'participant_count' => 10,
        ], $overrides);
    }

    /**
     * Extract dates from quick-reservation links rendered for a room.
     *
     * @return array<int, string>
     */
    private function quickReservationDatesForRoom(string $html, int $roomId): array
    {
        preg_match_all('/<a\b[^>]*\bhref="([^"]+)"[^>]*>/i', $html, $matches);

        $dates = [];

        foreach ($matches[1] as $href) {
            $decoded = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $path = parse_url($decoded, PHP_URL_PATH);

            if ($path !== '/reservations/create') {
                continue;
            }

            parse_str((string) parse_url($decoded, PHP_URL_QUERY), $query);

            if ((int) ($query['room_id'] ?? 0) !== $roomId) {
                continue;
            }

            $date = $query['reservation_date'] ?? null;

            if (is_string($date) && $date !== '') {
                $dates[] = $date;
            }
        }

        sort($dates);

        return array_values(array_unique($dates));
    }

    public function test_mahasiswa_sees_quick_reservation_button_in_every_calendar_view(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $day = $this->calendarResponse($student, ['view' => 'day', 'date' => self::FUTURE_DATE]);
        $day->assertViewHas('showQuickReserve', true)
            ->assertSee('Reservasi Kelas');
        $this->assertSame(
            [self::FUTURE_DATE],
            $this->quickReservationDatesForRoom((string) $day->getContent(), $room->id)
        );

        $week = $this->calendarResponse($student, ['view' => 'week', 'start' => self::WEEK_START]);
        $week->assertViewHas('showQuickReserve', true)
            ->assertSee('Reservasi Kelas');
        $this->assertSame(
            ['2027-06-09', '2027-06-10', '2027-06-11', '2027-06-12', '2027-06-13'],
            $this->quickReservationDatesForRoom((string) $week->getContent(), $room->id)
        );

        $month = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6]);
        $month->assertViewHas('showQuickReserve', true)
            ->assertSee('Reservasi Kelas');
        $this->assertSame(
            [self::TODAY],
            $this->quickReservationDatesForRoom((string) $month->getContent(), $room->id)
        );
    }

    public function test_admin_and_dosen_do_not_see_quick_reservation_button(): void
    {
        $room = $this->makeRoom();

        $viewQueries = [
            ['view' => 'day', 'date' => self::FUTURE_DATE],
            ['view' => 'week', 'start' => self::WEEK_START],
            ['view' => 'month', 'year' => 2027, 'month' => 6],
        ];

        foreach (['admin', 'dosen'] as $roleSlug) {
            $actor = $this->makeUser($roleSlug);

            foreach ($viewQueries as $query) {
                $response = $this->calendarResponse($actor, $query);

                $response->assertViewHas('showQuickReserve', false)
                    ->assertDontSee('Reservasi Kelas');
                $this->assertSame(
                    [],
                    $this->quickReservationDatesForRoom((string) $response->getContent(), $room->id)
                );
            }

            $this->actingAs($actor)
                ->get(route('reservations.create'))
                ->assertOk()
                ->assertViewIs('reservations.create');
        }
    }

    public function test_day_button_link_opens_existing_create_form_with_prefill(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $expectedUrl = route('reservations.create', [
            'room_id' => $room->id,
            'reservation_date' => self::FUTURE_DATE,
        ]);

        $this->calendarResponse($student, ['view' => 'day', 'date' => self::FUTURE_DATE])
            ->assertSee($expectedUrl);

        $this->actingAs($student)
            ->get($expectedUrl)
            ->assertOk()
            ->assertViewIs('reservations.create')
            ->assertViewHas('prefillRoomId', $room->id)
            ->assertViewHas('prefillDate', self::FUTURE_DATE);
    }

    public function test_create_prefills_room_and_date_and_old_input_takes_precedence(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom(['name' => 'Ruang Prefill A']);
        $otherRoom = $this->makeRoom(['name' => 'Ruang Prefill B']);

        $prefillResponse = $this->actingAs($student)
            ->get(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => self::FUTURE_DATE,
            ]));

        $prefillResponse->assertOk()
            ->assertViewIs('reservations.create')
            ->assertViewHas('prefillRoomId', $room->id)
            ->assertViewHas('prefillDate', self::FUTURE_DATE)
            ->assertSee('value="'.$room->id.'" selected', false)
            ->assertSee('value="'.self::FUTURE_DATE.'"', false)
            ->assertSee('room_id: '.$room->id, false)
            ->assertSee('reservation_date: "'.self::FUTURE_DATE.'"', false);

        $oldDate = '2027-06-11';

        $oldResponse = $this->actingAs($student)
            ->withSession(['_old_input' => [
                'room_id' => (string) $otherRoom->id,
                'reservation_date' => $oldDate,
                'start_time' => '08:00',
            ]])
            ->get(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => self::FUTURE_DATE,
            ]));

        $oldResponse->assertOk()
            ->assertSee('value="'.$otherRoom->id.'" selected', false)
            ->assertDontSee('value="'.$room->id.'" selected', false)
            ->assertSee('value="'.$oldDate.'"', false)
            ->assertSee('room_id: "'.$otherRoom->id.'"', false)
            ->assertSee('reservation_date: "'.$oldDate.'"', false)
            ->assertSee('start_time: "08:00"', false);
    }

    public function test_create_ignores_invalid_and_malicious_prefill_parameters(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();
        $inactiveRoom = $this->makeRoom(['name' => 'Ruang Nonaktif', 'is_active' => false]);
        Holiday::create(['date' => '2027-06-12', 'name' => 'Libur Uji Prefill']);

        $invalidQueries = [
            [
                'query' => ['room_id' => [$room->id], 'reservation_date' => [self::FUTURE_DATE]],
                'room' => null,
                'date' => null,
            ],
            [
                'query' => ['room_id' => 'abc', 'reservation_date' => 'not-a-date'],
                'room' => null,
                'date' => null,
            ],
            [
                'query' => ['room_id' => 999999, 'reservation_date' => '2027-02-30'],
                'room' => null,
                'date' => null,
            ],
            [
                'query' => ['room_id' => '-1', 'reservation_date' => '2027-6-10'],
                'room' => null,
                'date' => null,
            ],
            [
                'query' => ['room_id' => $inactiveRoom->id, 'reservation_date' => '2027-06-12'],
                'room' => null,
                'date' => null,
            ],
        ];

        foreach ($invalidQueries as $case) {
            $response = $this->actingAs($student)
                ->get(route('reservations.create', $case['query']));

            $response->assertOk()
                ->assertViewIs('reservations.create')
                ->assertViewHas('prefillRoomId', $case['room'])
                ->assertViewHas('prefillDate', $case['date']);
        }

        $pastDateResponse = $this->actingAs($student)
            ->get(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-06-08',
            ]));

        $pastDateResponse->assertOk()
            ->assertViewHas('prefillRoomId', $room->id)
            ->assertViewHas('prefillDate', null);

        $holidayResponse = $this->actingAs($student)
            ->get(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-06-12',
            ]));

        $holidayResponse->assertOk()
            ->assertViewHas('prefillRoomId', $room->id)
            ->assertViewHas('prefillDate', null);

        $extraParamsResponse = $this->actingAs($student)
            ->get(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => self::FUTURE_DATE,
                'start_time' => '09:00',
                'end_time' => '11:00',
                'participant_count' => 20,
                'purpose' => 'Parameter yang tidak boleh diprefill',
            ]));

        $extraParamsResponse->assertOk()
            ->assertViewHas('prefillRoomId', $room->id)
            ->assertViewHas('prefillDate', self::FUTURE_DATE)
            ->assertDontSee('start_time: "09:00"', false)
            ->assertDontSee('end_time: "11:00"', false)
            ->assertDontSee('participant_count: 20', false)
            ->assertDontSee('purpose: "Parameter yang tidak boleh diprefill"', false);
    }

    public function test_day_button_is_disabled_for_past_and_holiday_dates(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $pastResponse = $this->calendarResponse($student, ['view' => 'day', 'date' => '2027-06-08']);
        $pastResponse->assertSee('Reservasi Kelas')
            ->assertSee('Tanggal sudah lewat')
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('title="Tanggal sudah lewat"', false)
            ->assertDontSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-06-08',
            ]));
        $this->assertSame([], $this->quickReservationDatesForRoom((string) $pastResponse->getContent(), $room->id));

        $pastMeta = $pastResponse->viewData('quickReserveDay');
        $this->assertFalse($pastMeta['enabled']);
        $this->assertNull($pastMeta['date']);
        $this->assertSame('Tanggal sudah lewat', $pastMeta['disabled_reason']);

        Holiday::create(['date' => self::FUTURE_DATE, 'name' => 'Libur Uji Hari']);

        $holidayResponse = $this->calendarResponse($student, ['view' => 'day', 'date' => self::FUTURE_DATE]);
        $holidayResponse->assertSee('Reservasi Kelas')
            ->assertSee('Hari libur kampus')
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('title="Hari libur kampus"', false)
            ->assertDontSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => self::FUTURE_DATE,
            ]));
        $this->assertSame([], $this->quickReservationDatesForRoom((string) $holidayResponse->getContent(), $room->id));

        $holidayMeta = $holidayResponse->viewData('quickReserveDay');
        $this->assertFalse($holidayMeta['enabled']);
        $this->assertNull($holidayMeta['date']);
        $this->assertSame('Hari libur kampus', $holidayMeta['disabled_reason']);
    }

    public function test_week_view_uses_cell_dates_and_holiday_aware_mobile_anchor(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();
        Holiday::create(['date' => self::TODAY, 'name' => 'Libur Tengah Minggu']);

        $response = $this->calendarResponse($student, ['view' => 'week', 'start' => self::WEEK_START]);

        $response->assertSee('Reservasi Kelas')
            ->assertSee('Tanggal: 10 Jun 2027')
            ->assertSee('Tanggal sudah lewat')
            ->assertSee('Hari libur kampus');

        $this->assertSame(
            ['2027-06-10', '2027-06-11', '2027-06-12', '2027-06-13'],
            $this->quickReservationDatesForRoom((string) $response->getContent(), $room->id)
        );

        foreach (['2027-06-07', '2027-06-08', '2027-06-09'] as $unavailableDate) {
            $response->assertDontSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => $unavailableDate,
            ]));
        }

        foreach (['2027-06-10', '2027-06-11', '2027-06-12', '2027-06-13'] as $availableDate) {
            $response->assertSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => $availableDate,
            ]));
        }

        $weekMeta = $response->viewData('quickReserveDates');
        $this->assertFalse($weekMeta['2027-06-08']['enabled']);
        $this->assertSame('Tanggal sudah lewat', $weekMeta['2027-06-08']['disabled_reason']);
        $this->assertFalse($weekMeta['2027-06-09']['enabled']);
        $this->assertSame('Hari libur kampus', $weekMeta['2027-06-09']['disabled_reason']);
        $this->assertTrue($weekMeta['2027-06-10']['enabled']);

        $anchor = $response->viewData('quickReserveWeekAnchor');
        $this->assertTrue($anchor['enabled']);
        $this->assertSame('2027-06-10', $anchor['date']);
    }

    public function test_month_view_uses_deterministic_anchor_caption_and_disables_past_month(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();
        Holiday::create(['date' => self::TODAY, 'name' => 'Libur Hari Ini']);

        $current = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6]);

        $current->assertSee('Reservasi Kelas')
            ->assertSee('Tanggal: 10 Jun 2027')
            ->assertSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-06-10',
            ]))
            ->assertDontSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => self::TODAY,
            ]));

        $this->assertSame(
            ['2027-06-10'],
            $this->quickReservationDatesForRoom((string) $current->getContent(), $room->id)
        );

        $currentAnchor = $current->viewData('quickReserveMonthAnchor');
        $this->assertTrue($currentAnchor['enabled']);
        $this->assertSame('2027-06-10', $currentAnchor['date']);

        $past = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 5]);

        $past->assertSee('Reservasi Kelas')
            ->assertSee('Tidak ada tanggal tersedia')
            ->assertSee('aria-disabled="true"', false);

        $this->assertSame([], $this->quickReservationDatesForRoom((string) $past->getContent(), $room->id));

        $pastAnchor = $past->viewData('quickReserveMonthAnchor');
        $this->assertFalse($pastAnchor['enabled']);
        $this->assertNull($pastAnchor['date']);
        $this->assertSame('Tidak ada tanggal tersedia', $pastAnchor['disabled_reason']);
    }

    public function test_building_filter_limits_rooms_and_quick_reservation_buttons_in_all_views(): void
    {
        $student = $this->makeUser('mahasiswa');
        $buildingA = Building::factory()->create(['name' => 'Gedung Quick A']);
        $buildingB = Building::factory()->create(['name' => 'Gedung Quick B']);
        $roomA = $this->makeRoom(['name' => 'Ruang Filter A', 'building_id' => $buildingA->id]);
        $roomB = $this->makeRoom(['name' => 'Ruang Filter B', 'building_id' => $buildingB->id]);

        $queries = [
            ['view' => 'day', 'date' => self::FUTURE_DATE, 'building' => $buildingA->id],
            ['view' => 'week', 'start' => self::WEEK_START, 'building' => $buildingA->id],
            ['view' => 'month', 'year' => 2027, 'month' => 6, 'building' => $buildingA->id],
        ];

        foreach ($queries as $query) {
            $response = $this->calendarResponse($student, $query);

            $response->assertSee('Ruang Filter A')
                ->assertDontSee('Ruang Filter B');

            $this->assertSame([$roomA->id], $response->viewData('rooms')->pluck('id')->all());
            $this->assertNotEmpty(
                $this->quickReservationDatesForRoom((string) $response->getContent(), $roomA->id)
            );
            $this->assertSame(
                [],
                $this->quickReservationDatesForRoom((string) $response->getContent(), $roomB->id)
            );
        }
    }

    public function test_existing_schedule_or_reservation_does_not_disable_quick_reservation_button(): void
    {
        $student = $this->makeUser('mahasiswa');
        $otherStudent = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'kamis',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'effective_start_date' => '2027-01-01',
            'effective_end_date' => '2027-12-31',
            'is_active' => true,
        ]);
        Reservation::factory()->create([
            'user_id' => $otherStudent->id,
            'room_id' => $room->id,
            'reservation_date' => self::FUTURE_DATE,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'status' => 'approved',
        ]);
        Reservation::factory()->create([
            'user_id' => $otherStudent->id,
            'room_id' => $room->id,
            'reservation_date' => self::FUTURE_DATE,
            'start_time' => '13:00',
            'end_time' => '14:00',
            'status' => 'pending',
        ]);

        $response = $this->calendarResponse($student, ['view' => 'day', 'date' => self::FUTURE_DATE]);

        $response->assertSee('Reservasi Kelas')
            ->assertDontSee('Hari libur kampus')
            ->assertDontSee('Tanggal sudah lewat')
            ->assertDontSee('Tidak ada tanggal tersedia')
            ->assertDontSee('aria-disabled="true"', false);
        $this->assertSame(
            [self::FUTURE_DATE],
            $this->quickReservationDatesForRoom((string) $response->getContent(), $room->id)
        );

        $dayMeta = $response->viewData('quickReserveDay');
        $this->assertTrue($dayMeta['enabled']);
        $this->assertSame(self::FUTURE_DATE, $dayMeta['date']);
    }

    public function test_calendar_and_create_form_only_offer_active_rooms(): void
    {
        $student = $this->makeUser('mahasiswa');
        $activeRoom = $this->makeRoom(['name' => 'Ruang Aktif Quick']);
        $inactiveRoom = $this->makeRoom(['name' => 'Ruang Nonaktif Quick', 'is_active' => false]);

        $calendar = $this->calendarResponse($student, ['view' => 'day', 'date' => self::FUTURE_DATE]);
        $calendar->assertSee('Ruang Aktif Quick')
            ->assertDontSee('Ruang Nonaktif Quick');
        $this->assertSame(
            [self::FUTURE_DATE],
            $this->quickReservationDatesForRoom((string) $calendar->getContent(), $activeRoom->id)
        );
        $this->assertSame(
            [],
            $this->quickReservationDatesForRoom((string) $calendar->getContent(), $inactiveRoom->id)
        );

        $create = $this->actingAs($student)
            ->get(route('reservations.create', [
                'room_id' => $inactiveRoom->id,
                'reservation_date' => self::FUTURE_DATE,
            ]));

        $create->assertOk()
            ->assertViewHas('prefillRoomId', null)
            ->assertDontSee('Ruang Nonaktif Quick');
    }

    public function test_backend_rejects_inactive_and_nonexistent_room_ids(): void
    {
        $student = $this->makeUser('mahasiswa');
        $inactiveRoom = $this->makeRoom(['is_active' => false]);

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($inactiveRoom))
            ->assertSessionHasErrors('room_id');

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload(999999))
            ->assertSessionHasErrors('room_id');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_backend_rejects_past_holiday_and_invalid_dates(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();
        Holiday::create(['date' => '2027-06-12', 'name' => 'Libur Uji Backend']);

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($room, [
                'reservation_date' => '2027-06-08',
            ]))
            ->assertSessionHasErrors('reservation_date');

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($room, [
                'reservation_date' => '2027-06-12',
            ]))
            ->assertSessionHasErrors('reservation_date');

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($room, [
                'reservation_date' => 'not-a-date',
            ]))
            ->assertSessionHasErrors('reservation_date');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_schedule_conflict_blocks_overlapping_submission(): void
    {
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

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($room, [
                'start_time' => '10:00',
                'end_time' => '12:00',
            ]))
            ->assertSessionHasErrors('time');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_adjacent_schedule_slot_is_accepted(): void
    {
        Notification::fake();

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

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($room, [
                'start_time' => '11:00',
                'end_time' => '13:00',
            ]))
            ->assertRedirect(route('reservations.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Reservation::where('user_id', $student->id)->count());
    }

    public function test_pending_and_approved_reservations_block_overlapping_submissions(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        foreach (['pending' => '2027-06-10', 'approved' => '2027-06-11'] as $status => $date) {
            Reservation::factory()->create([
                'room_id' => $room->id,
                'reservation_date' => $date,
                'start_time' => '09:00',
                'end_time' => '11:00',
                'status' => $status,
            ]);

            $this->actingAs($student)
                ->post(route('reservations.store'), $this->reservationPayload($room, [
                    'reservation_date' => $date,
                    'start_time' => '10:00',
                    'end_time' => '12:00',
                ]))
                ->assertSessionHasErrors('time');
        }

        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_cancelled_expired_and_rejected_reservations_do_not_block_submission(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        foreach (['cancelled' => '2027-06-10', 'expired' => '2027-06-11', 'rejected' => '2027-06-12'] as $status => $date) {
            Reservation::factory()->create([
                'room_id' => $room->id,
                'reservation_date' => $date,
                'start_time' => '09:00',
                'end_time' => '11:00',
                'status' => $status,
            ]);

            $this->actingAs($student)
                ->post(route('reservations.store'), $this->reservationPayload($room, [
                    'reservation_date' => $date,
                    'start_time' => '10:00',
                    'end_time' => '12:00',
                ]))
                ->assertRedirect(route('reservations.index'))
                ->assertSessionHasNoErrors();

            $this->assertSame(
                1,
                Reservation::where('user_id', $student->id)
                    ->where('room_id', $room->id)
                    ->whereDate('reservation_date', $date)
                    ->where('status', 'pending')
                    ->count()
            );
        }
    }

    public function test_adjacent_reservation_slot_is_accepted(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => self::FUTURE_DATE,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'status' => 'approved',
        ]);

        $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($room, [
                'start_time' => '11:00',
                'end_time' => '13:00',
            ]))
            ->assertRedirect(route('reservations.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Reservation::where('user_id', $student->id)->count());
    }

    public function test_prefilled_values_submit_through_existing_reservation_flow(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $otherStudent = $this->makeUser('mahasiswa');
        $room = $this->makeRoom(['capacity' => 30]);

        $response = $this->actingAs($student)
            ->post(route('reservations.store'), $this->reservationPayload($room, [
                'start_time' => '13:00',
                'end_time' => '15:00',
                'lecturer_name' => 'Dr. Uji Quick',
                'participant_count' => 20,
                'purpose' => 'Kegiatan uji alur reservasi lama',
                'user_id' => $otherStudent->id,
                'status' => 'approved',
                'verification_token' => 'forged-token',
            ]));

        $response->assertRedirect(route('reservations.index'))
            ->assertSessionHas('success', 'Reservasi berhasil diajukan.')
            ->assertSessionHasNoErrors();

        $reservation = Reservation::where('user_id', $student->id)->firstOrFail();

        $this->assertSame($room->id, $reservation->room_id);
        $this->assertSame(self::FUTURE_DATE, $reservation->reservation_date->format('Y-m-d'));
        $this->assertSame('13:00', $reservation->start_time);
        $this->assertSame('15:00', $reservation->end_time);
        $this->assertSame('Dr. Uji Quick', $reservation->lecturer_name);
        $this->assertSame('pending', $reservation->status);
        $this->assertNotNull($reservation->expire_at);
        $this->assertNull($reservation->verification_token);
        $this->assertSame(0, Reservation::where('user_id', $otherStudent->id)->count());

        $this->assertDatabaseHas('reservation_logs', [
            'reservation_id' => $reservation->id,
            'actor_id' => $student->id,
            'action' => 'created',
            'status_after' => 'pending',
        ]);

        Notification::assertSentTo(
            $student,
            ReservationNotification::class,
            fn (ReservationNotification $notification): bool => $notification->actionType === 'created'
                && $notification->title === 'Pengajuan Reservasi Berhasil'
        );
    }

    public function test_guest_and_unverified_student_cannot_access_quick_reserve_routes(): void
    {
        $room = $this->makeRoom();
        $prefillUrl = route('reservations.create', [
            'room_id' => $room->id,
            'reservation_date' => self::FUTURE_DATE,
        ]);

        $this->get(route('calendar.index'))->assertRedirect(route('login'));
        $this->get($prefillUrl)->assertRedirect(route('login'));
        $this->post(route('reservations.store'), $this->reservationPayload($room))
            ->assertRedirect(route('login'));

        $pendingStudent = User::factory()->mahasiswa()->pending()->create();
        $pendingStudent->forceFill([
            'role_id' => Role::where('slug', 'mahasiswa')->firstOrFail()->id,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
            'must_change_password' => false,
        ])->save();

        $this->actingAs($pendingStudent)
            ->get(route('calendar.index'))
            ->assertRedirect(route('auth.registration.pending'));

        $this->actingAs($pendingStudent)
            ->get($prefillUrl)
            ->assertRedirect(route('auth.registration.pending'));

        $this->assertDatabaseCount('reservations', 0);
    }
}

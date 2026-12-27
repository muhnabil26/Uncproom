<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CalendarMonthlyGridTest extends TestCase
{
    use RefreshDatabase;

    private const TODAY = '2027-06-09';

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
            'name' => 'Ruang Grid Bulanan',
            'type' => Room::TYPE_RUANGAN,
            'capacity' => 40,
            'is_active' => true,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeSchedule(Room $room, array $overrides = []): Schedule
    {
        return Schedule::factory()->create(array_merge([
            'room_id' => $room->id,
            'day' => 'kamis',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'effective_start_date' => '2027-06-01',
            'effective_end_date' => '2027-06-30',
            'is_active' => true,
        ], $overrides));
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

    public function test_month_grid_renders_all_dates_in_monday_first_weeks(): void
    {
        $student = $this->makeUser('mahasiswa');
        $this->makeRoom();

        $response = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6]);

        $weeks = $response->viewData('monthWeeks');

        $this->assertCount(5, $weeks);
        foreach ($weeks as $week) {
            $this->assertCount(7, $week);
        }

        $this->assertSame(
            [null, '2027-06-01', '2027-06-02', '2027-06-03', '2027-06-04', '2027-06-05', '2027-06-06'],
            $weeks[0]
        );
        $this->assertSame(
            ['2027-06-28', '2027-06-29', '2027-06-30', null, null, null, null],
            $weeks[4]
        );

        $meta = $response->viewData('monthDayMeta');
        $this->assertCount(30, $meta);
        $this->assertArrayHasKey('2027-06-01', $meta);
        $this->assertArrayHasKey('2027-06-30', $meta);

        $response->assertSeeInOrder([
            '<div class="calendar-month-head">Senin</div>',
            '<div class="calendar-month-head">Selasa</div>',
            '<div class="calendar-month-head">Rabu</div>',
            '<div class="calendar-month-head">Kamis</div>',
            '<div class="calendar-month-head">Jumat</div>',
            '<div class="calendar-month-head">Sabtu</div>',
            '<div class="calendar-month-head">Minggu</div>',
        ], false);

        foreach (range(1, 30) as $day) {
            $date = sprintf('2027-06-%02d', $day);
            $response->assertSee('selected='.$date, false);
        }
    }

    public function test_month_grid_includes_sunday_dates_and_all_weekday_headers(): void
    {
        $student = $this->makeUser('mahasiswa');
        $this->makeRoom();

        $response = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6]);
        $meta = $response->viewData('monthDayMeta');

        foreach (['2027-06-06', '2027-06-13', '2027-06-20', '2027-06-27'] as $sunday) {
            $this->assertArrayHasKey($sunday, $meta);
            $this->assertSame(0, $meta[$sunday]['schedules']);
            $response->assertSee('selected='.$sunday, false);
        }

        $response->assertSee('<div class="calendar-month-head">Minggu</div>', false);
    }

    public function test_month_navigation_links_point_to_adjacent_months_and_preserve_building_filter(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create(['name' => 'Gedung Navigasi']);
        $this->makeRoom(['building_id' => $building->id]);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'building' => $building->id,
        ]);

        $response->assertSee(route('calendar.index', [
            'view' => 'month', 'building' => $building->id, 'year' => 2027, 'month' => 5,
        ]))->assertSee(route('calendar.index', [
            'view' => 'month', 'building' => $building->id, 'year' => 2027, 'month' => 7,
        ]))->assertSee(route('calendar.index', [
            'view' => 'month', 'building' => $building->id, 'year' => 2027, 'month' => 6,
        ]));

        $response->assertSee(route('calendar.index', [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'building' => $building->id,
            'selected' => '2027-06-10',
        ]));
    }

    public function test_month_navigation_handles_year_boundary(): void
    {
        $student = $this->makeUser('mahasiswa');
        $this->makeRoom();

        // January 2027 starts on a Friday → four leading Monday-first blanks.
        $january = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 1]);
        $this->assertSame(
            [null, null, null, null, '2027-01-01', '2027-01-02', '2027-01-03'],
            $january->viewData('monthWeeks')[0]
        );
        $january->assertSee(route('calendar.index', ['view' => 'month', 'year' => 2026, 'month' => 12]))
            ->assertSee(route('calendar.index', ['view' => 'month', 'year' => 2027, 'month' => 2]))
            ->assertSee('value="2027-01"', false);

        $december = $this->calendarResponse($student, ['view' => 'month', 'year' => 2026, 'month' => 12]);
        $december->assertViewHas('month', 12)
            ->assertViewHas('year', 2026)
            ->assertSee(route('calendar.index', ['view' => 'month', 'year' => 2026, 'month' => 11]))
            ->assertSee(route('calendar.index', ['view' => 'month', 'year' => 2027, 'month' => 1]))
            ->assertSee('value="2026-12"', false);
    }

    public function test_legacy_date_month_parameter_still_supported_and_separate_from_selected(): void
    {
        $student = $this->makeUser('mahasiswa');
        $this->makeRoom();

        // Legacy `date=YYYY-MM` still drives the displayed month (unchanged meaning).
        $legacy = $this->calendarResponse($student, ['view' => 'month', 'date' => '2027-08']);
        $legacy->assertViewHas('year', 2027)
            ->assertViewHas('month', 8)
            ->assertViewHas('selectedDate', '2027-08-01');

        // Both parameters together: `date` picks the month, `selected` picks the day.
        $combined = $this->calendarResponse($student, [
            'view' => 'month', 'date' => '2027-08', 'selected' => '2027-08-15',
        ]);
        $combined->assertViewHas('year', 2027)
            ->assertViewHas('month', 8)
            ->assertViewHas('selectedDate', '2027-08-15');

        // `selected` never changes the displayed month; out-of-month values fall back to the anchor.
        $selectedOnly = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-08-15',
        ]);
        $selectedOnly->assertViewHas('year', 2027)
            ->assertViewHas('month', 6)
            ->assertViewHas('selectedDate', self::TODAY);
    }

    public function test_selected_date_within_month_renders_detail_panel_for_that_date(): void
    {
        $student = $this->makeUser('mahasiswa');
        $otherStudent = $this->makeUser('mahasiswa');
        $building = Building::factory()->create(['name' => 'Gedung Panel']);
        $room = $this->makeRoom([
            'name' => 'Ruang Panel A',
            'capacity' => 40,
            'building_id' => $building->id,
        ]);

        $thursdaySchedule = $this->makeSchedule($room, ['subject_name' => 'Sistem Operasi Panel']);
        $fridaySchedule = $this->makeSchedule($room, ['day' => 'jumat', 'subject_name' => 'Jaringan Komputer Panel']);

        $selectedReservation = Reservation::factory()->create([
            'user_id' => $otherStudent->id,
            'room_id' => $room->id,
            'reservation_date' => '2027-06-10',
            'status' => 'approved',
            'purpose' => 'Rapat Himpunan Panel',
        ]);
        $otherReservation = Reservation::factory()->create([
            'user_id' => $otherStudent->id,
            'room_id' => $room->id,
            'reservation_date' => '2027-06-11',
            'status' => 'approved',
            'purpose' => 'Kegiatan Lain Panel',
        ]);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-10',
        ]);

        $response->assertViewHas('selectedDate', '2027-06-10')
            ->assertViewHas('holiday', null)
            ->assertViewHas('quickReserveDay', fn (array $day) => $day['enabled'] === true
                && $day['date'] === '2027-06-10');

        $this->assertSame([$thursdaySchedule->id], $response->viewData('selectedSchedules')->pluck('id')->all());
        $this->assertSame([$selectedReservation->id], $response->viewData('selectedReservations')->pluck('id')->all());

        $response->assertSee('Kamis, 10 Juni 2027')
            ->assertSee('Ruang Panel A')
            ->assertSee('Gedung Panel')
            ->assertSee('40 orang')
            ->assertSee('Sistem Operasi Panel')
            ->assertSee('Rapat Himpunan Panel')
            ->assertSee($otherStudent->name)
            ->assertDontSee('Jaringan Komputer Panel')
            ->assertDontSee('Kegiatan Lain Panel');

        $html = (string) $response->getContent();
        $this->assertSame(1, substr_count($html, 'aria-current="date"'));
        $this->assertMatchesRegularExpression(
            '/<a href="[^"]*selected=2027-06-10"[^>]*class="calendar-month-cell[^"]*is-selected/',
            $html
        );
    }

    public function test_invalid_out_of_month_and_array_selected_values_fall_back_to_anchor(): void
    {
        $student = $this->makeUser('mahasiswa');
        $this->makeRoom();

        $invalidSelections = [
            ['selected' => '2027-07-05'],
            ['selected' => '2027-05-31'],
            ['selected' => '2027-02-30'],
            ['selected' => 'not-a-date'],
            ['selected' => ['2027-06-10']],
        ];

        foreach ($invalidSelections as $selection) {
            $response = $this->calendarResponse($student, [
                'view' => 'month', 'year' => 2027, 'month' => 6,
            ] + $selection);

            $response->assertViewHas('year', 2027)
                ->assertViewHas('month', 6)
                ->assertViewHas('selectedDate', self::TODAY);
            $this->assertSame('2027-06-09', $response->viewData('quickReserveDay')['date']);
        }
    }

    public function test_default_selection_is_first_available_anchor_and_skips_holiday_today(): void
    {
        $student = $this->makeUser('mahasiswa');
        $this->makeRoom();

        $response = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6]);

        $response->assertViewHas('selectedDate', self::TODAY)
            ->assertViewHas('quickReserveDay', fn (array $day) => $day['enabled'] === true
                && $day['date'] === self::TODAY)
            ->assertSee('is-today')
            ->assertSee('Rabu, 9 Juni 2027');

        $meta = $response->viewData('monthDayMeta');
        $this->assertTrue($meta['2027-06-09']['is_today']);
        $this->assertFalse($meta['2027-06-08']['is_today']);
        $this->assertTrue($meta['2027-06-08']['is_past']);
        $this->assertFalse($meta['2027-06-10']['is_past']);

        Holiday::create(['date' => self::TODAY, 'name' => 'Libur Hari Ini']);

        $withHoliday = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6]);
        $withHoliday->assertViewHas('selectedDate', '2027-06-10')
            ->assertViewHas('quickReserveDay', fn (array $day) => $day['enabled'] === true
                && $day['date'] === '2027-06-10')
            ->assertSee('Tanggal: 10 Jun 2027');

        $anchor = $withHoliday->viewData('quickReserveMonthAnchor');
        $this->assertTrue($anchor['enabled']);
        $this->assertSame('2027-06-10', $anchor['date']);
    }

    public function test_clicking_past_date_shows_panel_with_disabled_quick_reserve_button(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom(['name' => 'Ruang Lampau']);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-08',
        ]);

        $response->assertViewHas('selectedDate', '2027-06-08')
            ->assertViewHas('quickReserveDay', fn (array $day) => $day['enabled'] === false
                && $day['date'] === null
                && $day['disabled_reason'] === 'Tanggal sudah lewat')
            ->assertSee('Selasa, 8 Juni 2027')
            ->assertSee('Tanggal sudah lewat')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-06-08',
            ]));

        $this->assertSame(0, $response->viewData('monthDayMeta')['2027-06-08']['schedules']);
    }

    public function test_past_month_keeps_disabled_state_and_selected_date_stays_viewable(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom(['name' => 'Ruang Bulan Lalu']);

        $past = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 5]);

        $past->assertViewHas('selectedDate', null)
            ->assertSee('Tidak ada tanggal tersedia')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-05-20',
            ]));

        $anchor = $past->viewData('quickReserveMonthAnchor');
        $this->assertFalse($anchor['enabled']);
        $this->assertNull($anchor['date']);
        $this->assertSame('Tidak ada tanggal tersedia', $anchor['disabled_reason']);

        $past->assertSee('selected=2027-05-01', false)
            ->assertSee('selected=2027-05-31', false);
        $this->assertCount(31, $past->viewData('monthDayMeta'));

        $selected = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 5, 'selected' => '2027-05-20',
        ]);

        $selected->assertViewHas('selectedDate', '2027-05-20')
            ->assertViewHas('quickReserveDay', fn (array $day) => $day['enabled'] === false
                && $day['disabled_reason'] === 'Tanggal sudah lewat')
            ->assertSee('Kamis, 20 Mei 2027')
            ->assertSee('Tanggal sudah lewat');
    }

    public function test_cell_holiday_indicator_and_holiday_panel_disables_quick_reserve(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();
        Holiday::create(['date' => '2027-06-10', 'name' => 'Libur Uji Kalender']);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-10',
        ]);

        $meta = $response->viewData('monthDayMeta');
        $this->assertSame('Libur Uji Kalender', $meta['2027-06-10']['holiday']);
        $this->assertNull($meta['2027-06-11']['holiday']);

        $response->assertSee('Hari libur: Libur Uji Kalender')
            ->assertSee('calendar-month-ind--holiday', false)
            ->assertViewHas('holiday', fn ($holiday) => $holiday !== null
                && $holiday->name === 'Libur Uji Kalender')
            ->assertViewHas('quickReserveDay', fn (array $day) => $day['enabled'] === false
                && $day['disabled_reason'] === 'Hari libur kampus')
            ->assertSee('Hari libur kampus')
            ->assertDontSee(route('reservations.create', [
                'room_id' => $room->id,
                'reservation_date' => '2027-06-10',
            ]));
    }

    public function test_cell_schedule_aggregation_respects_day_effective_range_and_room_filter(): void
    {
        $student = $this->makeUser('mahasiswa');
        $roomA = $this->makeRoom(['name' => 'Ruang Jadwal A']);
        $roomB = $this->makeRoom(['name' => 'Ruang Jadwal B']);

        // Kamis full month → Thursdays 3, 10, 17, 24.
        $this->makeSchedule($roomA);
        // Kamis only on 2027-06-10.
        $this->makeSchedule($roomA, [
            'effective_start_date' => '2027-06-10',
            'effective_end_date' => '2027-06-10',
        ]);
        // Kamis range ending 2027-06-03 → only the first Thursday.
        $this->makeSchedule($roomA, [
            'effective_start_date' => '2027-06-01',
            'effective_end_date' => '2027-06-03',
        ]);
        // Jumat full month on room B → Fridays 4, 11, 18, 25.
        $this->makeSchedule($roomB, ['day' => 'jumat']);
        // Inactive schedule must be ignored.
        $this->makeSchedule($roomA, ['is_active' => false]);

        // Kamis range ending before the first Thursday of the month → covers no cell.
        $roomC = $this->makeRoom(['name' => 'Ruang Jadwal C']);
        $this->makeSchedule($roomC, [
            'effective_start_date' => '2027-06-01',
            'effective_end_date' => '2027-06-02',
        ]);

        $response = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6]);
        $meta = $response->viewData('monthDayMeta');

        $this->assertSame(2, $meta['2027-06-03']['schedules']);
        $this->assertSame(2, $meta['2027-06-10']['schedules']);
        $this->assertSame(1, $meta['2027-06-17']['schedules']);
        $this->assertSame(1, $meta['2027-06-24']['schedules']);
        $this->assertSame(1, $meta['2027-06-04']['schedules']);
        $this->assertSame(0, $meta['2027-06-01']['schedules']);
        $this->assertSame(0, $meta['2027-06-06']['schedules']);
    }

    public function test_cell_reservation_aggregation_counts_pending_and_approved_with_role_scoping(): void
    {
        $student = $this->makeUser('mahasiswa');
        $otherStudent = $this->makeUser('mahasiswa');
        $dosen = $this->makeUser('dosen');
        $admin = $this->makeUser('admin');
        $room = $this->makeRoom();

        Reservation::factory()->create([
            'user_id' => $otherStudent->id, 'room_id' => $room->id,
            'reservation_date' => '2027-06-12', 'status' => 'pending', 'purpose' => 'Pending Lain',
        ]);
        Reservation::factory()->create([
            'user_id' => $otherStudent->id, 'room_id' => $room->id,
            'reservation_date' => '2027-06-12', 'status' => 'approved', 'purpose' => 'Approved Lain',
        ]);
        Reservation::factory()->create([
            'user_id' => $student->id, 'room_id' => $room->id,
            'reservation_date' => '2027-06-12', 'status' => 'pending', 'purpose' => 'Pending Sendiri',
        ]);
        Reservation::factory()->create([
            'user_id' => $otherStudent->id, 'room_id' => $room->id,
            'reservation_date' => '2027-06-13', 'status' => 'pending', 'purpose' => 'Pending Besok',
        ]);

        $studentMeta = $this->calendarResponse($student, ['view' => 'month', 'year' => 2027, 'month' => 6])
            ->viewData('monthDayMeta');
        $this->assertSame(1, $studentMeta['2027-06-12']['pending']);
        $this->assertSame(1, $studentMeta['2027-06-12']['approved']);
        $this->assertSame(0, $studentMeta['2027-06-13']['pending']);
        $this->assertSame(0, $studentMeta['2027-06-13']['approved']);

        $dosenMeta = $this->calendarResponse($dosen, ['view' => 'month', 'year' => 2027, 'month' => 6])
            ->viewData('monthDayMeta');
        $this->assertSame(0, $dosenMeta['2027-06-12']['pending']);
        $this->assertSame(1, $dosenMeta['2027-06-12']['approved']);

        $adminMeta = $this->calendarResponse($admin, ['view' => 'month', 'year' => 2027, 'month' => 6])
            ->viewData('monthDayMeta');
        $this->assertSame(2, $adminMeta['2027-06-12']['pending']);
        $this->assertSame(1, $adminMeta['2027-06-12']['approved']);
        $this->assertSame(1, $adminMeta['2027-06-13']['pending']);
    }

    public function test_cell_free_rooms_indicator_is_slot_based_not_full_day(): void
    {
        $student = $this->makeUser('mahasiswa');
        $roomA = $this->makeRoom(['name' => 'Ruang Slot A']);
        $roomB = $this->makeRoom(['name' => 'Ruang Slot B']);

        $this->makeSchedule($roomA, [
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-10',
        ]);
        $meta = $response->viewData('monthDayMeta');

        $this->assertSame(2, $meta['2027-06-10']['total_rooms']);
        $this->assertSame(1, $meta['2027-06-10']['free_rooms']);
        $this->assertSame(1, $meta['2027-06-10']['schedules']);
        $this->assertSame(2, $meta['2027-06-11']['free_rooms']);

        // A single 09:00–11:00 event on room A does not mark room A unavailable all day:
        // its quick-reserve action stays enabled for the same date (slot-level occupancy).
        $response->assertSee('1 kosong')
            ->assertSee('2 kosong')
            ->assertSee(route('reservations.create', [
                'room_id' => $roomA->id,
                'reservation_date' => '2027-06-10',
            ]));

        Reservation::factory()->create([
            'user_id' => $student->id, 'room_id' => $roomB->id,
            'reservation_date' => '2027-06-10', 'status' => 'pending',
            'start_time' => '13:00', 'end_time' => '14:00',
        ]);

        $withReservation = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6,
        ])->viewData('monthDayMeta');

        $this->assertSame(0, $withReservation['2027-06-10']['free_rooms']);
        $this->assertSame(1, $withReservation['2027-06-10']['pending']);
    }

    public function test_panel_schedules_respect_effective_range_and_day_of_week(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom(['name' => 'Ruang Jadwal Panel']);

        $fullMonth = $this->makeSchedule($room, ['subject_name' => 'Matkul Kamis Penuh']);
        $this->makeSchedule($room, [
            'effective_start_date' => '2027-06-01',
            'effective_end_date' => '2027-06-03',
            'subject_name' => 'Matkul Kamis Awal Saja',
        ]);
        $this->makeSchedule($room, ['day' => 'jumat', 'subject_name' => 'Matkul Jumat']);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-10',
        ]);

        $this->assertSame([$fullMonth->id], $response->viewData('selectedSchedules')->pluck('id')->all());

        $response->assertSee('Matkul Kamis Penuh')
            ->assertDontSee('Matkul Kamis Awal Saja')
            ->assertDontSee('Matkul Jumat');
    }

    public function test_panel_reservations_only_include_selected_date(): void
    {
        $student = $this->makeUser('mahasiswa');
        $otherStudent = $this->makeUser('mahasiswa');
        $room = $this->makeRoom();

        $selectedReservation = Reservation::factory()->create([
            'user_id' => $otherStudent->id, 'room_id' => $room->id,
            'reservation_date' => '2027-06-10', 'status' => 'approved',
            'purpose' => 'Reservasi Tanggal Terpilih',
        ]);
        $otherDateReservation = Reservation::factory()->create([
            'user_id' => $otherStudent->id, 'room_id' => $room->id,
            'reservation_date' => '2027-06-11', 'status' => 'approved',
            'purpose' => 'Reservasi Tanggal Lain',
        ]);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-10',
        ]);

        $this->assertSame([$selectedReservation->id], $response->viewData('selectedReservations')->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [$selectedReservation->id, $otherDateReservation->id],
            $response->viewData('reservations')->pluck('id')->all()
        );

        $response->assertSee('Reservasi Tanggal Terpilih')
            ->assertSee($otherStudent->name)
            ->assertDontSee('Reservasi Tanggal Lain');
    }

    public function test_quick_reservation_button_matches_selected_date_for_student_and_hidden_for_other_roles(): void
    {
        $student = $this->makeUser('mahasiswa');
        $roomA = $this->makeRoom(['name' => 'Ruang QR A']);
        $roomB = $this->makeRoom(['name' => 'Ruang QR B']);

        $studentResponse = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-15',
        ]);

        $studentResponse->assertSee('Reservasi Kelas')
            ->assertSee(route('reservations.create', [
                'room_id' => $roomA->id, 'reservation_date' => '2027-06-15',
            ]))
            ->assertSee(route('reservations.create', [
                'room_id' => $roomB->id, 'reservation_date' => '2027-06-15',
            ]))
            ->assertDontSee('reservation_date=2027-06-14', false)
            ->assertDontSee('reservation_date=2027-06-16', false);

        // Existing prefill flow keeps working with the selected date passed through.
        $this->actingAs($student)
            ->get(route('reservations.create', [
                'room_id' => $roomA->id, 'reservation_date' => '2027-06-15',
            ]))
            ->assertOk()
            ->assertViewIs('reservations.create')
            ->assertViewHas('prefillRoomId', $roomA->id)
            ->assertViewHas('prefillDate', '2027-06-15');

        foreach (['admin', 'dosen'] as $roleSlug) {
            $actor = $this->makeUser($roleSlug);

            $this->calendarResponse($actor, [
                'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-15',
            ])->assertViewHas('showQuickReserve', false)
                ->assertDontSee('Reservasi Kelas')
                ->assertDontSee(route('reservations.create', [
                    'room_id' => $roomA->id, 'reservation_date' => '2027-06-15',
                ]));
        }
    }

    public function test_building_filter_limits_grid_aggregates_and_panel_rooms(): void
    {
        $student = $this->makeUser('mahasiswa');
        $buildingA = Building::factory()->create(['name' => 'Gedung Grid A']);
        $buildingB = Building::factory()->create(['name' => 'Gedung Grid B']);
        $roomA = $this->makeRoom([
            'name' => 'Ruang Grid A', 'building_id' => $buildingA->id, 'capacity' => 30,
        ]);
        $roomB = $this->makeRoom(['name' => 'Ruang Grid B', 'building_id' => $buildingB->id]);

        $this->makeSchedule($roomA, ['day' => 'kamis']);
        $this->makeSchedule($roomB, ['day' => 'jumat']);
        Reservation::factory()->create([
            'user_id' => $student->id, 'room_id' => $roomB->id,
            'reservation_date' => '2027-06-11', 'status' => 'pending',
        ]);

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6,
            'building' => $buildingA->id, 'selected' => '2027-06-10',
        ]);
        $meta = $response->viewData('monthDayMeta');

        $this->assertSame(1, $meta['2027-06-10']['total_rooms']);
        $this->assertSame(1, $meta['2027-06-10']['schedules']);
        $this->assertSame(0, $meta['2027-06-10']['free_rooms']);
        $this->assertSame(1, $meta['2027-06-11']['total_rooms']);
        $this->assertSame(0, $meta['2027-06-11']['schedules']);
        $this->assertSame(0, $meta['2027-06-11']['pending']);
        $this->assertSame(1, $meta['2027-06-11']['free_rooms']);

        $this->assertSame([$roomA->id], $response->viewData('rooms')->pluck('id')->all());
        $response->assertSee('Ruang Grid A')
            ->assertSee('30 orang')
            ->assertDontSee('Ruang Grid B')
            ->assertSee(route('calendar.index', [
                'view' => 'month', 'year' => 2027, 'month' => 6,
                'building' => $buildingA->id, 'selected' => '2027-06-10',
            ]));
    }

    public function test_month_view_eager_loads_reservation_users_without_n_plus_one(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = $this->makeRoom(['name' => 'Ruang N Plus One']);

        $owners = [];
        foreach (range(1, 4) as $index) {
            $owner = $this->makeUser('mahasiswa');
            $owners[] = $owner;
            Reservation::factory()->create([
                'user_id' => $owner->id, 'room_id' => $room->id,
                'reservation_date' => '2027-06-10', 'status' => 'approved',
                'purpose' => 'Reservasi Eager '.$index,
            ]);
        }

        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->calendarResponse($student, [
            'view' => 'month', 'year' => 2027, 'month' => 6, 'selected' => '2027-06-10',
        ]);

        $queries = array_map(fn (array $query) => $query['query'], DB::getQueryLog());
        DB::disableQueryLog();

        foreach ($owners as $owner) {
            $response->assertSee($owner->name);
        }

        $userQueries = array_values(array_filter(
            $queries,
            fn (string $query) => str_contains($query, 'from "users"')
                || str_contains($query, 'from `users`')
                || str_contains($query, 'from users ')
        ));
        $this->assertLessThanOrEqual(
            2,
            count($userQueries),
            'N+1 users pada view bulan terdeteksi: '.count($userQueries).' query users.'
        );

        $scheduleQueries = array_values(array_filter(
            $queries,
            fn (string $query) => str_contains($query, 'from "schedules"')
                || str_contains($query, 'from `schedules`')
                || str_contains($query, 'from schedules ')
        ));
        $this->assertCount(1, $scheduleQueries);

        $reservationQueries = array_values(array_filter(
            $queries,
            fn (string $query) => str_contains($query, 'from "reservations"')
                || str_contains($query, 'from `reservations`')
                || str_contains($query, 'from reservations ')
        ));
        $this->assertCount(1, $reservationQueries);

        $this->assertLessThanOrEqual(
            14,
            count($queries),
            'Total query kalender bulanan melebihi anggaran konstan: '.count($queries)
        );
    }
}

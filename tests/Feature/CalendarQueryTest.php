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
use Tests\TestCase;

class CalendarQueryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeUser(string $roleSlug = 'mahasiswa'): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function queries(): array
    {
        return array_map(fn ($q) => $q['query'], DB::getQueryLog());
    }

    public function test_day_view_eagerloads_reservation_users_without_n_plus_one(): void
    {
        $studentA = $this->makeUser();
        $studentB = $this->makeUser();
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $studentA->id,
            'room_id' => $room->id,
            'reservation_date' => now()->format('Y-m-d'),
            'status' => 'approved',
        ]);
        Reservation::factory()->create([
            'user_id' => $studentB->id,
            'room_id' => $room->id,
            'reservation_date' => now()->format('Y-m-d'),
            'status' => 'pending',
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->actingAs($this->makeUser('admin'))
            ->get(route('calendar.index', ['view' => 'day', 'date' => now()->format('Y-m-d')]));

        $response->assertOk();
        $response->assertSee($studentA->name);
        $response->assertSee($studentB->name);

        // Eager load: query `users` untuk daftar reservasi maksimal 1 (whereIn).
        // Query auth (1) tetap ada; N+1 lama menambah 1 query per reservasi.
        $usersQueries = array_values(array_filter(
            $this->queries(),
            fn ($q) => str_contains($q, 'from "users"') || str_contains($q, 'from `users`') || str_contains($q, 'from users ')
        ));

        $this->assertLessThanOrEqual(
            2,
            count($usersQueries),
            'N+1 users pada view hari terdeteksi: '.count($usersQueries).' query users.'
        );
    }

    public function test_week_view_runs_single_schedule_query(): void
    {
        $room = Room::factory()->create();

        foreach (range(1, 12) as $i) {
            Schedule::factory()->create([
                'room_id' => $room->id,
                'day' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat'][$i % 5],
                'effective_start_date' => now()->subDays(30)->format('Y-m-d'),
                'effective_end_date' => now()->addDays(90)->format('Y-m-d'),
            ]);
        }

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($this->makeUser())
            ->get(route('calendar.index', ['view' => 'week', 'start' => now()->startOfWeek()->format('Y-m-d')]))
            ->assertOk();

        $scheduleQueries = array_filter(
            $this->queries(),
            fn ($q) => str_contains($q, 'from "schedules"') || str_contains($q, 'from `schedules`') || str_contains($q, 'from schedules ')
        );

        // Sebelum optimasi: 6-7 query (satu per tanggal). Setelah: tepat 1.
        $this->assertCount(1, $scheduleQueries);
    }

    public function test_week_view_schedule_set_equivalence(): void
    {
        $room = Room::factory()->create();
        $monday = now()->startOfWeek()->startOfDay();

        $make = fn (string $day, string $start, string $end) => Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => $day,
            'effective_start_date' => $start,
            'effective_end_date' => $end,
        ]);

        // (a) aktif seluruh minggu, (b) aktif hanya Rabu-Kamis minggu ini.
        $full = $make('rabu', $monday->copy()->subDays(30)->format('Y-m-d'), $monday->copy()->addDays(60)->format('Y-m-d'));
        $midweek = $make('jumat', $monday->copy()->addDays(2)->format('Y-m-d'), $monday->copy()->addDays(3)->format('Y-m-d'));

        // (c) aktif hanya minggu depan, (d) aktif hanya minggu lalu.
        $nextWeek = $make('senin', $monday->copy()->addDays(7)->format('Y-m-d'), $monday->copy()->addDays(9)->format('Y-m-d'));
        $lastWeek = $make('selasa', $monday->copy()->subDays(7)->format('Y-m-d'), $monday->copy()->subDays(5)->format('Y-m-d'));

        // (e) hari jumat, aktif sepekan → tetap harus tampil.
        $friday = $make('jumat', $monday->copy()->subDays(7)->format('Y-m-d'), $monday->copy()->addDays(7)->format('Y-m-d'));

        $response = $this->actingAs($this->makeUser())
            ->get(route('calendar.index', ['view' => 'week', 'start' => $monday->format('Y-m-d')]))
            ->assertOk();

        $ids = $response->viewData('schedules')->pluck('id')->all();

        $this->assertTrue(in_array($full->id, $ids));
        $this->assertTrue(in_array($midweek->id, $ids));
        $this->assertTrue(in_array($friday->id, $ids));
        $this->assertFalse(in_array($nextWeek->id, $ids));
        $this->assertFalse(in_array($lastWeek->id, $ids));
    }

    public function test_month_view_includes_last_day_reservations_holidays_and_schedules(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeUser();
        $lastDay = Carbon::create(2026, 9, 30);

        $reservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => $lastDay,
            'status' => 'approved',
        ]);
        $holiday = Holiday::create([
            'date' => $lastDay,
            'name' => 'Libur Akhir September',
        ]);
        $schedule = Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'rabu',
            'effective_start_date' => Carbon::create(2026, 9, 1),
            'effective_end_date' => $lastDay,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'month', 'year' => 2026, 'month' => 9]));

        $response->assertOk();

        $reservationIds = $response->viewData('reservations')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $holidayIds = $response->viewData('holidays')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $scheduleIds = $response->viewData('schedules')->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->assertContains($reservation->id, $reservationIds);
        $this->assertContains($holiday->id, $holidayIds);
        $this->assertContains($schedule->id, $scheduleIds);
    }

    public function test_week_view_includes_last_day_reservations_holidays_and_schedules(): void
    {
        $room = Room::factory()->create();
        $user = $this->makeUser();
        $weekStart = '2026-09-27';
        $lastDay = Carbon::create(2026, 10, 3);

        $reservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => $lastDay,
            'status' => 'approved',
            'purpose' => 'Uji Akhir Minggu',
        ]);
        $holiday = Holiday::create([
            'date' => $lastDay,
            'name' => 'Libur Akhir Minggu',
        ]);
        $schedule = Schedule::factory()->create([
            'room_id' => $room->id,
            'subject_name' => 'Uji Jadwal',
            'day' => 'sabtu',
            'effective_start_date' => $lastDay,
            'effective_end_date' => $lastDay,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'week', 'start' => $weekStart]));

        $response->assertOk();

        $this->assertContains(
            $reservation->id,
            $response->viewData('reservations')->pluck('id')->map(fn ($id) => (int) $id)->all()
        );
        $this->assertContains(
            $holiday->id,
            $response->viewData('holidays')->pluck('id')->map(fn ($id) => (int) $id)->all()
        );
        $this->assertContains(
            $schedule->id,
            $response->viewData('schedules')->pluck('id')->map(fn ($id) => (int) $id)->all()
        );

        // Also prove the week grid renders date-cast models on the last day.
        $response->assertSee('Uji Akhir Minggu');
        $response->assertSee('Libur Akhir Minggu');
        $response->assertSee('Uji Jadwal');
    }

    public function test_building_dropdown_runs_constant_queries_and_keeps_order(): void
    {
        $b1 = Building::factory()->create();
        $b2 = Building::factory()->create();
        $b3 = Building::factory()->create();

        // Urutan pluck (first-occurrence) menentukan urutan dropdown lama.
        Room::factory()->create(['building_id' => $b2->id]);
        Room::factory()->create(['building_id' => $b1->id]);
        Room::factory()->create(['building_id' => $b3->id]);
        Room::factory()->create(['building_id' => $b1->id]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->actingAs($this->makeUser())
            ->get(route('calendar.index', ['view' => 'month']))
            ->assertOk();

        $dropdownOrder = $response->viewData('buildings')->pluck('id')->all();

        // Urutan lama = urutan pluck (first-occurrence) dari distinct building_id.
        // Bandingkan dengan urutan sumber agar data seeder ikut tercover.
        $expectedOrder = Room::select('building_id')->distinct()->pluck('building_id')->filter()->all();
        $this->assertSame($expectedOrder, $dropdownOrder, 'Urutan dropdown gedung harus mengikuti urutan pluck (first-occurrence).');

        $buildingQueries = array_filter(
            $this->queries(),
            fn ($q) => str_contains($q, 'from "buildings"') || str_contains($q, 'from `buildings`') || str_contains($q, 'from buildings ')
        );

        // Tidak boleh ada lagi lookup per-id (N+1 Building::find).
        $singleIdLookups = array_filter(
            $buildingQueries,
            fn ($q) => str_contains($q, 'where "buildings"."id" = ?')
                || str_contains($q, 'where `buildings`.`id` =')
        );
        $this->assertSame([], array_values($singleIdLookups), 'N+1 Building::find terdeteksi pada dropdown gedung.');

        // Total query buildings tetap kecil: 1 whereIn + 1 eager rooms.
        $this->assertLessThanOrEqual(2, count($buildingQueries));
    }
}

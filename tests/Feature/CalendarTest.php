<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeUser(): User
    {
        return User::factory()->create();
    }

    // ── guest redirect ────────────────────────────────────────────────────
    public function test_guest_redirected_from_calendar(): void
    {
        $this->get(route('calendar.index'))->assertRedirect(route('login'));
    }

    // ── month view ────────────────────────────────────────────────────────
    public function test_month_view_loads_for_authenticated_user(): void
    {
        Room::factory()->create();
        Schedule::factory()->count(3)->create();
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'month']))
            ->assertOk()
            ->assertViewIs('calendar.index');
    }

    public function test_month_view_passes_rooms_and_schedules(): void
    {
        $room = Room::factory()->create();
        Schedule::factory()->create([
            'room_id' => $room->id,
            'effective_start_date' => now()->startOfMonth()->format('Y-m-d'),
            'effective_end_date' => now()->endOfMonth()->format('Y-m-d'),
        ]);
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'month']));

        $response->assertOk();
        $this->assertNotEmpty($response->viewData('rooms'));
        $this->assertNotEmpty($response->viewData('schedules'));
    }

    public function test_month_view_filters_by_building(): void
    {
        $b1 = Building::factory()->create();
        $b2 = Building::factory()->create();
        $r1 = Room::factory()->create(['building_id' => $b1->id]);
        $r2 = Room::factory()->create(['building_id' => $b2->id]);
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'month', 'building' => $b1->id]));

        $response->assertOk();
        $this->assertTrue($response->viewData('rooms')->every(fn ($r) => $r->building_id === $b1->id));
    }

    public function test_month_view_handles_zero_padded_and_invalid_month_parameters(): void
    {
        $user = $this->makeUser();
        $room = Room::factory()->create();
        $septemberReservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => '2026-09-15',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'month', 'date' => '2026-09']));

        $response->assertOk();
        $this->assertSame(2026, $response->viewData('year'));
        $this->assertSame(9, $response->viewData('month'));
        $this->assertContains(
            $septemberReservation->id,
            $response->viewData('reservations')->pluck('id')->map(fn ($id) => (int) $id)->all()
        );

        foreach (['2026-99', '2026-13', '2026-00'] as $invalidMonth) {
            $response = $this->actingAs($user)
                ->get(route('calendar.index', ['view' => 'month', 'date' => $invalidMonth]));

            $response->assertOk();
            $this->assertSame(now()->year, $response->viewData('year'));
            $this->assertSame(now()->month, $response->viewData('month'));
        }

        $response = $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'month', 'year' => 2026, 'month' => 13]));

        $response->assertOk();
        $this->assertSame(now()->year, $response->viewData('year'));
        $this->assertSame(now()->month, $response->viewData('month'));
    }

    public function test_invalid_day_and_week_dates_fall_back_without_server_error(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'day', 'date' => '2026-02-30']));
        $response->assertOk();
        $this->assertSame(now()->format('Y-m-d'), $response->viewData('date'));

        foreach (['not-a-date', '2026-13-01'] as $invalidStart) {
            $response = $this->actingAs($user)
                ->get(route('calendar.index', ['view' => 'week', 'start' => $invalidStart]));

            $response->assertOk();
            $dates = $response->viewData('dates');
            $this->assertCount(7, $dates);
            $this->assertSame(now()->startOfWeek()->format('Y-m-d'), $dates[0]);
        }

        // Array-shaped query values must not cause a type error/HTTP 500.
        $this->actingAs($user)
            ->get(route('calendar.index', [
                'view' => ['day'],
                'room' => ['1'],
                'building' => ['1'],
            ]))
            ->assertOk();
    }

    // ── day view ──────────────────────────────────────────────────────────
    public function test_day_view_loads_with_date(): void
    {
        Room::factory()->create();
        $user = $this->makeUser();
        $date = Carbon::now()->format('Y-m-d');

        $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'day', 'date' => $date]))
            ->assertOk()
            ->assertViewIs('calendar.index');
    }

    // ── week view ─────────────────────────────────────────────────────────
    public function test_week_view_loads(): void
    {
        Room::factory()->create();
        $user = $this->makeUser();
        $start = Carbon::now()->startOfWeek()->format('Y-m-d');

        $this->actingAs($user)
            ->get(route('calendar.index', ['view' => 'week', 'start' => $start]))
            ->assertOk()
            ->assertViewIs('calendar.index');
    }
}

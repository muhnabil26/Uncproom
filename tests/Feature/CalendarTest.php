<?php

namespace Tests\Feature;

use App\Models\Building;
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

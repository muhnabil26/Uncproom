<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarCssVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function adminUser(): User
    {
        return User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->firstOrFail();
    }

    public function test_week_view_contains_new_calendar_classes(): void
    {
        $admin = $this->adminUser();
        Building::factory()->create();
        Room::factory()->count(3)->create();

        $response = $this->actingAs($admin)
            ->get(route('calendar.index', ['view' => 'week']));

        $response->assertOk()
            ->assertSee('calendar-week-table')
            ->assertSee('today-col')
            ->assertSee('day-cell');
    }

    public function test_day_view_contains_card_classes(): void
    {
        $admin = $this->adminUser();
        Building::factory()->create();
        Room::factory()->create();

        $response = $this->actingAs($admin)
            ->get(route('calendar.index', ['view' => 'day']));

        $response->assertOk()
            ->assertSee('calendar-day-room-card')
            ->assertSee('calendar-day-empty-badge');
    }

    public function test_full_page_includes_dashboard_css_asset(): void
    {
        $admin = $this->adminUser();
        $response = $this->actingAs($admin)
            ->get(route('calendar.index'));

        $response->assertOk()
            ->assertSee('/build/assets/dashboard-')
            ->assertSee('/build/assets/app-');
    }
}

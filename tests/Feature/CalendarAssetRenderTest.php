<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarAssetRenderTest extends TestCase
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

    public function test_calendar_week_page_contains_correct_asset_urls(): void
    {
        $admin = $this->adminUser();
        Building::factory()->create();

        $response = $this->actingAs($admin)
            ->get(route('calendar.index', ['view' => 'week']));

        $html = $response->assertOk()->getContent();

        // Must contain asset URLs matching current build pattern
        $this->assertMatchesRegularExpression('#/build/assets/app-[A-Za-z0-9_-]+\.css#', $html);
        $this->assertMatchesRegularExpression('#/build/assets/dashboard-[A-Za-z0-9_-]+\.css#', $html);
        // Old stale hashes must not appear
        $this->assertStringNotContainsString('app-CrOFWS0c', $html);
        $this->assertStringNotContainsString('dashboard-2pqkKvKQ', $html);

        // Must contain layout elements
        $this->assertStringContainsString('UNCP Room', $html);
        $this->assertStringContainsString('sidebar', $html);

        // Must contain calendar week table classes
        $this->assertStringContainsString('calendar-week-table', $html);
        $this->assertStringContainsString('today-col', $html);
    }
}

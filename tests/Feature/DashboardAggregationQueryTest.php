<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardAggregationQueryTest extends TestCase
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

    public function test_admin_dashboard_without_reservations_shows_zero(): void
    {
        $admin = $this->makeUser('admin');

        $this->assertSame(0, Reservation::count());

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();

        $stats = $response->viewData('stats');
        $this->assertSame(0, $stats['total_reservations']);
        foreach (['pending', 'approved', 'rejected', 'cancelled', 'expired'] as $status) {
            $this->assertSame(0, $stats["{$status}_reservations"]);
        }
    }

    public function test_mahasiswa_dashboard_aggregation_is_exact_and_isolated_per_user(): void
    {
        $student = $this->makeUser('mahasiswa');
        $other = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        foreach ([
            'pending' => 2,
            'approved' => 3,
            'rejected' => 1,
            'cancelled' => 1,
            'expired' => 2,
        ] as $status => $count) {
            Reservation::factory()->count($count)->create([
                'user_id' => $student->id,
                'room_id' => $room->id,
                'status' => $status,
            ]);
        }

        // Reservasi user lain tidak boleh masuk agregasi user ini.
        Reservation::factory()->count(4)->create([
            'user_id' => $other->id,
            'room_id' => $room->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));
        $response->assertOk();

        $stats = $response->viewData('stats');
        $this->assertSame(9, $stats['total_reservations']);
        $this->assertSame(2, $stats['pending_reservations']);
        $this->assertSame(3, $stats['approved_reservations']);
        $this->assertSame(1, $stats['rejected_reservations']);
        $this->assertSame(1, $stats['cancelled_reservations']);
        $this->assertSame(2, $stats['expired_reservations']);
    }

    public function test_dashboard_does_not_run_per_status_count_queries(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();
        Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($student)->get(route('dashboard'))->assertOk();

        $sql = array_map(fn ($q) => $q['query'], DB::getQueryLog());

        // Pola query lama: select count(*) ... where status = ?
        $perStatusCounts = array_filter(
            $sql,
            fn ($q) => str_contains($q, 'count(*)') && str_contains($q, 'where status')
        );
        $this->assertSame([], array_values($perStatusCounts));

        // Agregasi kondisional harus terpakai.
        $this->assertTrue(
            array_filter($sql, fn ($q) => str_contains($q, "SUM(status = 'pending')")) !== [],
            'Query agregasi kondisional SUM(status = ...) tidak ditemukan pada dashboard.'
        );
    }

    public function test_authenticated_layout_runs_exactly_two_notification_queries(): void
    {
        $student = $this->makeUser('mahasiswa');

        foreach (range(1, 3) as $i) {
            DatabaseNotification::create([
                'id' => (string) Str::uuid(),
                'type' => 'app.stageb.test',
                'notifiable_type' => User::class,
                'notifiable_id' => $student->id,
                'data' => [
                    'title' => "Notifikasi $i",
                    'message' => "Pesan pengujian $i.",
                ],
            ]);
        }

        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->actingAs($student)->get(route('reservations.index'))->assertOk();

        $sql = array_map(fn ($q) => $q['query'], DB::getQueryLog());
        $notificationQueries = array_filter(
            $sql,
            fn ($q) => str_contains($q, 'notifications')
        );

        // 1 count (badge) + 1 take(5) (dropdown), dihitung sekali via view composer.
        $this->assertCount(2, $notificationQueries);
    }
}

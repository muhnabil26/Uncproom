<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationLog;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ExpirePendingReservationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** @test */
    public function test_pending_reservation_with_past_expire_at_becomes_expired(): void
    {
        $room = Room::factory()->create();
        $user = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertNotNull($user);

        $reservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'expire_at' => Carbon::yesterday(),
        ]);

        $beforeLogs = ReservationLog::where('reservation_id', $reservation->id)->count();
        $this->assertEquals('pending', $reservation->fresh()->status);

        Artisan::call('reservations:expire-pending');

        $fresh = $reservation->fresh();
        $this->assertEquals('expired', $fresh->status);

        $logCount = ReservationLog::where('reservation_id', $reservation->id)
            ->where('action', 'expired')
            ->count();
        $this->assertGreaterThan($beforeLogs, $logCount);
    }

    /** @test */
    public function test_approved_reservation_not_expired_even_if_past_expire_at(): void
    {
        $room = Room::factory()->create();
        $user = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertNotNull($user);

        $reservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => 'approved',
            'expire_at' => Carbon::yesterday(),
        ]);

        $this->assertEquals('approved', $reservation->fresh()->status);

        Artisan::call('reservations:expire-pending');

        $fresh = $reservation->fresh();
        $this->assertEquals('approved', $fresh->status);
    }

    /** @test */
    public function test_command_is_idempotent_and_does_not_duplicate_logs(): void
    {
        $room = Room::factory()->create();
        $user = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertNotNull($user);

        $reservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'expire_at' => Carbon::yesterday(),
        ]);

        $beforeFirst = ReservationLog::where('reservation_id', $reservation->id)
            ->where('action', 'expired')
            ->count();

        Artisan::call('reservations:expire-pending');
        $afterFirst = ReservationLog::where('reservation_id', $reservation->id)
            ->where('action', 'expired')
            ->count();

        $this->assertEquals($beforeFirst + 1, $afterFirst);
        $this->assertEquals('expired', $reservation->fresh()->status);

        // Second run — idempotent; no new logs for same reservation
        Artisan::call('reservations:expire-pending');
        $afterSecond = ReservationLog::where('reservation_id', $reservation->id)
            ->where('action', 'expired')
            ->count();

        $this->assertEquals($afterFirst, $afterSecond);
    }
}

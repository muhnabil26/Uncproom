<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\ReservationLog;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Notifications\ReservationNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReservationExpiryTest extends TestCase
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

    public function test_artisan_command_expires_past_pending_reservations(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        // Expired pending reservation
        $expiredPending = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
            'expire_at' => Carbon::now()->subMinutes(10),
        ]);

        $this->artisan('reservations:expire-pending')
            ->assertSuccessful();

        $expiredPending->refresh();
        $this->assertSame('expired', $expiredPending->status);

        Notification::assertSentTo($student, ReservationNotification::class, function ($notification) use ($expiredPending) {
            return $notification->actionType === 'expired'
                && $notification->reservation->id === $expiredPending->id;
        });
    }

    public function test_approved_reservations_are_never_expired(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        // Approved reservation with past expire_at must remain approved!
        $approved = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'expire_at' => Carbon::now()->subMinutes(30),
        ]);

        $this->artisan('reservations:expire-pending')
            ->assertSuccessful();

        $approved->refresh();
        $this->assertSame('approved', $approved->status);
    }

    public function test_future_pending_reservations_are_not_expired(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $futurePending = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
            'expire_at' => Carbon::now()->addDays(2),
        ]);

        $this->artisan('reservations:expire-pending')
            ->assertSuccessful();

        $futurePending->refresh();
        $this->assertSame('pending', $futurePending->status);
    }

    public function test_expiry_command_is_idempotent(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
            'expire_at' => Carbon::now()->subHour(),
        ]);

        // Run 1
        $this->artisan('reservations:expire-pending')->assertSuccessful();
        $this->assertSame('expired', $reservation->fresh()->status);
        $logsCountFirstRun = ReservationLog::where('reservation_id', $reservation->id)->where('action', 'expired')->count();
        $this->assertSame(1, $logsCountFirstRun);

        // Run 2 (idempotent: no duplicate logs or mutations)
        $this->artisan('reservations:expire-pending')->assertSuccessful();
        $logsCountSecondRun = ReservationLog::where('reservation_id', $reservation->id)->where('action', 'expired')->count();
        $this->assertSame(1, $logsCountSecondRun);
    }

    public function test_expiry_creates_audit_log_with_status_transition(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
            'expire_at' => Carbon::now()->subMinutes(5),
        ]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        $log = ReservationLog::where('reservation_id', $reservation->id)
            ->where('action', 'expired')
            ->first();

        $this->assertNotNull($log);
        $this->assertNull($log->actor_id);
        $this->assertSame('pending', $log->status_before);
        $this->assertSame('expired', $log->status_after);
        $this->assertStringContainsString('kedaluwarsa', strtolower($log->note));
    }
}

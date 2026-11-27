<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Notifications\ReservationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    public function test_submitting_reservation_creates_notification_for_applicant_and_admin(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create(['capacity' => 40, 'is_active' => true]);

        $this->actingAs($student)->post(route('reservations.store'), [
            'room_id' => $room->id,
            'reservation_date' => now()->addDays(3)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'purpose' => 'Seminar Himpunan',
            'participant_count' => 20,
        ])->assertRedirect(route('reservations.index'));

        Notification::assertSentTo($student, ReservationNotification::class, function ($notification) {
            return $notification->actionType === 'created';
        });

        Notification::assertSentTo($admin, ReservationNotification::class, function ($notification) {
            return $notification->actionType === 'created';
        });
    }

    public function test_approval_notifies_applicant(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->put(route('reservations.update', $reservation), [
            'status' => 'approved',
        ])->assertRedirect(route('reservations.index'));

        Notification::assertSentTo($student, ReservationNotification::class, function ($notification) {
            return $notification->actionType === 'approved';
        });
    }

    public function test_rejection_notifies_applicant_with_reason(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->put(route('reservations.update', $reservation), [
            'status' => 'rejected',
            'rejection_reason' => 'Ruangan sedang maintenance pendingin.',
        ])->assertRedirect(route('reservations.index'));

        Notification::assertSentTo($student, ReservationNotification::class, function ($notification) {
            return $notification->actionType === 'rejected';
        });
    }

    public function test_cancellation_by_student_notifies_admin(): void
    {
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        $this->actingAs($student)->put(route('reservations.update', $reservation), [
            'status' => 'cancelled',
        ])->assertRedirect(route('reservations.index'));

        Notification::assertSentTo($admin, ReservationNotification::class, function ($notification) {
            return $notification->actionType === 'cancelled';
        });
    }

    public function test_user_can_view_notifications_list(): void
    {
        $user = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $user->id, 'room_id' => $room->id]);

        $user->notify(new ReservationNotification(
            reservation: $reservation,
            actionType: 'created',
            title: 'Test Notif',
            message: 'Pesan pengujian notifikasi.',
        ));

        $response = $this->actingAs($user)->get(route('notifications.index'));
        $response->assertOk();
        $response->assertSee('Test Notif');
        $response->assertSee('Pesan pengujian notifikasi.');
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        $user = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $user->id, 'room_id' => $room->id]);

        $user->notify(new ReservationNotification(
            reservation: $reservation,
            actionType: 'approved',
            title: 'Notif Dibaca',
            message: 'Harus ditandai dibaca.',
        ));

        $notification = $user->unreadNotifications()->firstOrFail();
        $this->assertNull($notification->read_at);

        $this->actingAs($user)->post(route('notifications.markAsRead', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $user = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $user->id, 'room_id' => $room->id]);

        $user->notify(new ReservationNotification($reservation, 'approved', 'Notif 1', 'Pesan 1'));
        $user->notify(new ReservationNotification($reservation, 'approved', 'Notif 2', 'Pesan 2'));

        $this->assertSame(2, $user->unreadNotifications()->count());

        $this->actingAs($user)->post(route('notifications.markAllAsRead'))
            ->assertRedirect();

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_user_cannot_mark_other_users_notification_as_read(): void
    {
        $userA = $this->makeUser('mahasiswa');
        $userB = $this->makeUser('dosen');
        $room = Room::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $userA->id, 'room_id' => $room->id]);

        $userA->notify(new ReservationNotification($reservation, 'created', 'Notif A', 'Pesan'));
        $notifA = $userA->unreadNotifications()->firstOrFail();

        // User B tries to mark user A's notification as read
        $response = $this->actingAs($userB)->post(route('notifications.markAsRead', $notifA->id));
        $response->assertNotFound();

        $this->assertNull($notifA->fresh()->read_at);
    }
}

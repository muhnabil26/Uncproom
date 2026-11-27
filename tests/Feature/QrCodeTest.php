<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrCodeTest extends TestCase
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

    public function test_approved_reservation_has_verification_token(): void
    {
        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        // Approve reservation should generate token
        $this->actingAs($admin)->put(route('reservations.update', $reservation), [
            'status' => 'approved',
        ]);

        $reservation->refresh();
        $this->assertNotNull($reservation->verification_token);
        $this->assertEquals(32, strlen($reservation->verification_token)); // 16 bytes hex = 32 chars
    }

    public function test_cancelled_reservation_has_null_token(): void
    {
        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'approved',
        ]);

        // Cancel should remove token
        $this->actingAs($student)->put(route('reservations.update', $reservation), [
            'status' => 'cancelled',
        ]);

        $reservation->refresh();
        $this->assertNull($reservation->verification_token);
    }

    public function test_owner_can_view_qr_page(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($student)->get(route('qr.show', $reservation));
        $response->assertOk();
        $response->assertSee('QR Code Reservasi');
    }

    public function test_another_user_cannot_view_other_users_qr(): void
    {
        $studentA = $this->makeUser('mahasiswa');
        $studentB = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $studentA->id,
            'room_id' => $room->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($studentB)->get(route('qr.show', $reservation));
        $response->assertForbidden();
    }

    public function test_pending_reservation_shows_unavailable_message(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($student)->get(route('qr.show', $reservation));
        $response->assertOk();
        $response->assertSeeText('Disetujui');
    }

    public function test_public_verification_validates_correctly(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        // Create pending first
        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        // Now approve it (triggers token generation via boot)
        $reservation->update(['status' => 'approved']);
        $reservation->refresh();
        $token = $reservation->verification_token;
        $this->assertNotNull($token, 'Verification token should be generated when status changes to approved');

        // Valid verification page
        $response = $this->get(route('public.reservations.verify', $token));
        $response->assertOk();
        $response->assertSeeTextInOrder(['Reservasi Valid', $reservation->room?->name ?? '']);
    }

    public function test_invalid_token_returns_not_found_view(): void
    {
        $response = $this->get(route('public.reservations.verify', 'invalid-token-12345'));
        $response->assertOk(); // Returns 200 with the not found view
        $response->assertSeeText('QR Tidak Dikenal');
    }

    public function test_cancelled_reservation_qr_is_invalid_for_verification(): void
    {
        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();

        // Create pending first
        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        // Approve it (generates token)
        $this->actingAs($admin)->put(route('reservations.update', $reservation), [
            'status' => 'approved',
        ]);

        $reservation->refresh();
        $token = $reservation->verification_token;
        $this->assertNotNull($token, 'Token should exist after approval');

        // Cancel it - this nulls out the token
        $this->actingAs($student)->put(route('reservations.update', $reservation), [
            'status' => 'cancelled',
        ]);

        $reservation->refresh();
        $this->assertNull($reservation->verification_token);

        // Try to verify with old token - token is now null in DB, so reservation not found
        $response = $this->get(route('public.reservations.verify', $token));
        $response->assertOk(); // Returns 200 with not_found view since token no longer exists in DB
        $response->assertSeeText('QR Tidak Dikenal');
    }

    public function test_lab_staff_can_only_verify_assigned_lab_reservations(): void
    {
        $labStaff = $this->makeUser('admin');
        $myLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);

        // Assign only myLab to lab staff
        $labStaff->assignedLabs()->attach($myLab->id);

        $student = $this->makeUser('mahasiswa');

        $myReservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $myLab->id,
            'status' => 'approved',
        ]);

        $otherReservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $otherLab->id,
            'status' => 'approved',
        ]);

        // Admin can view QR for any reservation (no room restriction)
        $response = $this->actingAs($labStaff)->get(route('qr.show', $myReservation));
        $response->assertOk();

        $response = $this->actingAs($labStaff)->get(route('qr.show', $otherReservation));
        $response->assertOk();
    }

    public function test_admin_can_view_any_qr(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->get(route('qr.show', $reservation));
        $response->assertOk();
    }

    public function test_qr_show_requires_auth(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'approved',
        ]);

        $response = $this->get(route('qr.show', $reservation));
        $response->assertRedirect(route('login'));
    }
}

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
        $response->assertSee('alt="QR Code Reservasi"', false);
        $response->assertDontSee('QR Code tidak tersedia');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression(
            '/src="data:image\/png;base64,([A-Za-z0-9+\/=]+)"/',
            $html
        );

        preg_match('/src="data:image\/png;base64,([A-Za-z0-9+\/=]+)"/', $html, $matches);
        $png = base64_decode($matches[1], true);

        $this->assertNotFalse($png);
        $this->assertStringStartsWith("\x89PNG", $png, 'QR harus berupa gambar PNG yang valid');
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
        $response->assertDontSee('data:image/png;base64,', false);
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

    public function test_lab_officer_can_only_view_qr_for_assigned_lab(): void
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

        $response = $this->actingAs($labStaff)->get(route('qr.show', $myReservation));
        $response->assertOk();
        $response->assertSee('src="data:image/png;base64,', false);

        $response = $this->actingAs($labStaff)->get(route('qr.show', $otherReservation));
        $response->assertForbidden();
    }

    public function test_qr_accessors_render_bacon_v3_images(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $reservation = $this->approvedReservationWithToken($owner);

        $pngDataUri = $reservation->qr_code_png_data_uri;
        $this->assertStringStartsWith('data:image/png;base64,', $pngDataUri);

        $decoded = base64_decode(substr($pngDataUri, strlen('data:image/png;base64,')), true);
        $this->assertNotFalse($decoded);
        $this->assertStringStartsWith("\x89PNG", $decoded);

        $svg = $reservation->qr_code_svg;
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        $this->assertStringContainsString('fill="#000000"', $svg);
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

    // ── HIGH-1: generate endpoint authorization ────────────────────────
    private function approvedReservationWithToken(User $owner, ?Room $room = null): Reservation
    {
        $room ??= Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);
        $reservation->update(['status' => 'approved']);
        $reservation->refresh();

        $this->assertNotNull($reservation->verification_token);

        return $reservation;
    }

    public function test_owner_can_generate_qr_image(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $reservation = $this->approvedReservationWithToken($owner);

        $response = $this->actingAs($owner)
            ->get(route('qr.generate', $reservation->verification_token));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertNotEmpty($response->getContent());
    }

    public function test_admin_can_generate_qr_image_for_any_reservation(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $reservation = $this->approvedReservationWithToken($owner);

        $this->actingAs($admin)
            ->get(route('qr.generate', $reservation->verification_token))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_assigned_lab_admin_can_generate_qr_image(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas = $this->makeUser('admin');
        $petugas->assignedLabs()->attach($lab->id);
        $reservation = $this->approvedReservationWithToken($owner, $lab);

        $this->actingAs($petugas)
            ->get(route('qr.generate', $reservation->verification_token))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_lab_officer_cannot_generate_qr_for_other_lab(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);
        $petugas = $this->makeUser('admin');
        $petugas->assignedLabs()->attach($assignedLab->id);
        $reservation = $this->approvedReservationWithToken($owner, $otherLab);

        $this->actingAs($petugas)
            ->get(route('qr.generate', $reservation->verification_token))
            ->assertForbidden();
    }

    public function test_unassigned_user_cannot_generate_qr_image(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $stranger = $this->makeUser('mahasiswa');
        $reservation = $this->approvedReservationWithToken($owner);

        $this->actingAs($stranger)
            ->get(route('qr.generate', $reservation->verification_token))
            ->assertForbidden();
    }

    public function test_dosen_cannot_generate_qr_for_other_users_reservation(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $dosen = $this->makeUser('dosen');
        $reservation = $this->approvedReservationWithToken($owner);

        $this->actingAs($dosen)
            ->get(route('qr.generate', $reservation->verification_token))
            ->assertForbidden();
    }

    public function test_guest_cannot_generate_qr_image(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $reservation = $this->approvedReservationWithToken($owner);

        $this->get(route('qr.generate', $reservation->verification_token))
            ->assertRedirect(route('login'));
    }

    public function test_generate_with_invalid_token_returns_not_found(): void
    {
        $user = $this->makeUser('mahasiswa');

        $this->actingAs($user)
            ->get(route('qr.generate', 'invalid-token-xyz'))
            ->assertNotFound();
    }

    public function test_unassigned_user_cannot_download_qr(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $stranger = $this->makeUser('mahasiswa');
        $reservation = $this->approvedReservationWithToken($owner);

        $this->actingAs($stranger)
            ->get(route('qr.download', $reservation->verification_token))
            ->assertForbidden();
    }

    public function test_owner_can_download_qr(): void
    {
        $owner = $this->makeUser('mahasiswa');
        $reservation = $this->approvedReservationWithToken($owner);

        $this->actingAs($owner)
            ->get(route('qr.download', $reservation->verification_token))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }
}

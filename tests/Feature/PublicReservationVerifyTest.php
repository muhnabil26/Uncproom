<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReservationVerifyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeUser(string $roleSlug): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function makeApprovedReservation(string $roomName = 'Lab Komputer 1'): array
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create(['name' => $roomName]);

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        $reservation->update(['status' => 'approved']);
        $reservation->refresh();

        return [$reservation, $student];
    }

    public function test_verify_url_without_token_returns_404(): void
    {
        $this->get('/verify')->assertNotFound();
    }

    public function test_invalid_token_shows_not_found_and_does_not_echo_token(): void
    {
        $randomToken = bin2hex(random_bytes(16));

        $response = $this->get(route('public.reservations.verify', $randomToken));

        $response->assertOk();
        $response->assertSeeText('QR Tidak Dikenal');
        $response->assertDontSee($randomToken, false);
    }

    public function test_valid_approved_token_shows_limited_data_only(): void
    {
        [$reservation, $student] = $this->makeApprovedReservation('Lab Komputer 1');

        $response = $this->get(route('public.reservations.verify', $reservation->verification_token));

        $response->assertOk();
        $response->assertSeeTextInOrder(['Reservasi Valid', 'Lab Komputer 1']);

        // PII pemohon tidak boleh bocor di halaman publik
        $response->assertDontSee($student->name, false);
        if ($student->email) {
            $response->assertDontSee($student->email, false);
        }
        if ($student->nim) {
            $response->assertDontSee($student->nim, false);
        }
        // Link detail internal tidak ditampilkan di halaman publik
        $response->assertDontSee('/reservations/'.$reservation->id, false);
    }

    public function test_token_of_non_approved_status_shows_invalid_status(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create(['name' => 'Ruang Meeting']);

        // Token di-attach manual pada reservasi pending (skenario data legacy).
        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
            'verification_token' => bin2hex(random_bytes(16)),
        ]);

        $response = $this->get(route('public.reservations.verify', $reservation->verification_token));

        $response->assertOk();
        $response->assertSeeText('Reservasi Tidak Valid');
        $response->assertSeeText('Pending');
        $response->assertDontSee($student->name, false);
    }

    public function test_token_cannot_access_other_reservation(): void
    {
        [$reservationA] = $this->makeApprovedReservation('Lab Komputer 1');
        [$reservationB] = $this->makeApprovedReservation('Lab Jaringan 2');

        $response = $this->get(route('public.reservations.verify', $reservationA->verification_token));

        $response->assertOk();
        $response->assertSee('Lab Komputer 1');
        $response->assertDontSee('Lab Jaringan 2');
    }

    public function test_cancelled_reservation_token_becomes_invalid(): void
    {
        [$reservation, $student] = $this->makeApprovedReservation('Lab Komputer 1');
        $token = $reservation->verification_token;
        $this->assertNotNull($token);

        $student->refresh();
        $reservation->update(['status' => 'cancelled']);

        $response = $this->get(route('public.reservations.verify', $token));
        $response->assertOk();
        $response->assertSeeText('QR Tidak Dikenal');
    }
}

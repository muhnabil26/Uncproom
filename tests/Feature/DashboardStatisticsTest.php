<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\ReservationLog;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatisticsTest extends TestCase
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

    public function test_super_admin_dashboard_shows_all_campus_statistics(): void
    {
        $admin = $this->makeUser('admin');
        Building::factory()->count(2)->create();
        Room::factory()->count(4)->create();

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewIs('dashboard.admin');
        $response->assertViewHas('stats');
        $stats = $response->viewData('stats');

        $this->assertGreaterThanOrEqual(2, $stats['total_buildings']);
        $this->assertGreaterThanOrEqual(4, $stats['total_rooms']);
        $this->assertArrayHasKey('pending_reservations', $stats);
        $this->assertArrayHasKey('approved_reservations', $stats);
        $this->assertArrayHasKey('expired_reservations', $stats);
    }

    public function test_admin_dashboard_shows_all_statistics(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('mahasiswa');

        Room::factory()->create(['type' => 'laboratorium', 'name' => 'Lab Komputer 1']);
        Room::factory()->create(['type' => 'ruangan', 'name' => 'Ruang A']);

        Reservation::factory()->create([
            'user_id' => $student->id,
            'purpose' => 'Praktikum Pemrograman',
            'status' => 'pending',
        ]);

        Reservation::factory()->create([
            'user_id' => $student->id,
            'purpose' => 'Ujian Akhir',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewIs('dashboard.admin');

        $stats = $response->viewData('stats');
        $this->assertGreaterThan(0, $stats['total_rooms']);
        $this->assertSame(2, $stats['total_reservations']);
        $this->assertSame(1, $stats['pending_reservations']);
        $this->assertSame(1, $stats['approved_reservations']);

        // Dashboard renders without error and shows admin navigation
        $response->assertSee('Dashboard Admin');
        $response->assertSee('Reservasi');
    }

    public function test_dosen_dashboard_only_shows_own_reservations_and_does_not_leak_other_users(): void
    {
        $dosen = $this->makeUser('dosen');
        $otherUser = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        // Own reservation
        Reservation::factory()->create([
            'user_id' => $dosen->id,
            'room_id' => $room->id,
            'purpose' => 'Kuliah Pengantar AI',
            'status' => 'approved',
        ]);

        // Other user's secret reservation
        Reservation::factory()->create([
            'user_id' => $otherUser->id,
            'room_id' => $room->id,
            'purpose' => 'Rapat Rahasia Organisasi Mahasiswa',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($dosen)->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewIs('dashboard.dosen');

        $stats = $response->viewData('stats');
        $this->assertSame(1, $stats['total_reservations']);
        $this->assertSame(1, $stats['approved_reservations']);

        $response->assertSee('Kuliah Pengantar AI');
        $response->assertDontSee('Rapat Rahasia Organisasi Mahasiswa');
    }

    public function test_mahasiswa_dashboard_only_shows_own_reservations_and_does_not_leak_other_users(): void
    {
        $studentA = $this->makeUser('mahasiswa');
        $studentB = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $studentA->id,
            'room_id' => $room->id,
            'purpose' => 'Belajar Kelompok Algoritma',
            'status' => 'pending',
        ]);

        Reservation::factory()->create([
            'user_id' => $studentB->id,
            'room_id' => $room->id,
            'purpose' => 'Latihan Debat Mahasiswa B',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($studentA)->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewIs('dashboard.mahasiswa');

        $stats = $response->viewData('stats');
        $this->assertSame(1, $stats['total_reservations']);
        $this->assertSame(1, $stats['pending_reservations']);

        $response->assertSee('Belajar Kelompok Algoritma');
        $response->assertDontSee('Latihan Debat Mahasiswa B');
    }

    public function test_reservation_timeline_shows_logs_and_respects_authorization(): void
    {
        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        ReservationLog::create([
            'reservation_id' => $reservation->id,
            'actor_id' => $student->id,
            'action' => 'created',
            'status_before' => null,
            'status_after' => 'pending',
            'note' => 'Pengajuan reservasi baru',
        ]);

        ReservationLog::create([
            'reservation_id' => $reservation->id,
            'actor_id' => $admin->id,
            'action' => 'approved',
            'status_before' => 'pending',
            'status_after' => 'approved',
            'note' => 'Disetujui oleh admin',
        ]);

        // Student owner can view their own timeline
        $response = $this->actingAs($student)->get(route('reservations.show', $reservation));
        $response->assertOk();
        $response->assertSee('Timeline Riwayat Aktivitas');
        $response->assertSee('Pengajuan Dibuat');
        $response->assertSee('Disetujui');
        $response->assertSee('Disetujui oleh admin');

        // Other student can view the detail page read-only, without action buttons
        $otherStudent = $this->makeUser('mahasiswa');
        $readOnlyResponse = $this->actingAs($otherStudent)->get(route('reservations.show', $reservation));
        $readOnlyResponse->assertOk();
        $readOnlyResponse->assertSee('Timeline Riwayat Aktivitas');
        $readOnlyResponse->assertDontSee('name="status" value="approved"', false);
        $readOnlyResponse->assertDontSee('name="status" value="rejected"', false);
        $readOnlyResponse->assertDontSee('name="status" value="cancelled"', false);
    }
}

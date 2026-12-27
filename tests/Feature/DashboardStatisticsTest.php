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

    public function test_global_admin_dashboard_shows_all_campus_statistics(): void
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

        // Other user's secret reservation — PENDING should never be shown
        Reservation::factory()->create([
            'user_id' => $otherUser->id,
            'room_id' => $room->id,
            'purpose' => 'Rapat Rahasia Organisasi Mahasiswa',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($dosen)->get(route('dashboard'));
        $response->assertOk();
        $response->assertViewIs('dashboard.dosen');

        $stats = $response->viewData('stats');
        $this->assertSame(1, $stats['total_reservations']);
        $this->assertSame(1, $stats['approved_reservations']);

        $response->assertSee('Kuliah Pengantar AI');
        // Pending reservation of other user must NOT appear anywhere on the page.
        $response->assertDontSee('Rapat Rahasia Organisasi Mahasiswa');

        // Approved reservations from OTHER users ARE visible on dashboard (cross-dosen policy).
        $otherDosen = $this->makeUser('dosen');
        Reservation::factory()->create([
            'user_id' => $otherDosen->id,
            'room_id' => $room->id,
            'purpose' => 'Seminar Nasional Lintas Dosen',
            'status' => 'approved',
        ]);

        $response2 = $this->actingAs($dosen)->get(route('dashboard'));
        $response2->assertOk();
        // Both own AND other-dosen approved reservations should appear.
        $response2->assertSee('Kuliah Pengantar AI');
        $response2->assertSee('Seminar Nasional Lintas Dosen');
        // But pending must still not leak.
        $response2->assertDontSee('Rapat Rahasia Organisasi Mahasiswa');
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

        // Mahasiswa lain tidak boleh membuka detail/timeline reservasi ini.
        $otherStudent = $this->makeUser('mahasiswa');
        $this->actingAs($otherStudent)
            ->get(route('reservations.show', $reservation))
            ->assertForbidden();
    }

    public function test_lab_officer_dashboard_only_shows_assigned_lab_reservations(): void
    {
        $petugas = $this->makeUser('admin');
        $assignedLab = Room::factory()->create(['name' => 'Lab Ditugaskan', 'type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['name' => 'Lab Lain', 'type' => 'laboratorium']);
        $petugas->assignedLabs()->attach($assignedLab->id);

        Reservation::factory()->create([
            'room_id' => $assignedLab->id,
            'purpose' => 'Praktikum Jaringan',
            'status' => 'pending',
        ]);
        Reservation::factory()->create([
            'room_id' => $otherLab->id,
            'purpose' => 'Praktikum Basis Data',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($petugas)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewIs('dashboard.lab');
        $response->assertSee('Dashboard Petugas Laboratorium');
        $response->assertSee('Praktikum Jaringan');
        $response->assertDontSee('Praktikum Basis Data');
        $this->assertSame(1, $response->viewData('stats')['total_reservations']);
    }

    // ── Dashboard Dosen: Daftar Ruangan yang Telah Disetujui ───────────────

    public function test_dosen_dashboard_shows_approved_reservations_section_by_default(): void
    {
        $dosen = $this->makeUser('dosen');
        $owner = $this->makeUser('dosen');
        $room = Room::factory()->create();
        $building = Building::factory()->create(['name' => 'Gedung Utama']);
        $room->update(['building_id' => $building->id]);

        Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Kuliah Umum Kewirausahaan',
            'reservation_date' => '2099-10-10',
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]);

        $response = $this->actingAs($dosen)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.dosen')
            ->assertSee('Daftar Ruangan yang Telah Disetujui')
            ->assertSee('Kuliah Umum Kewirausahaan')
            ->assertSee($room->name)
            ->assertSee('Gedung Utama')
            ->assertSee('08:00')
            ->assertSee('10:00');

        $this->assertSame(1, $response->viewData('approvedReservations')->total());
    }

    public function test_dosen_dashboard_approved_list_excludes_all_non_approved_statuses(): void
    {
        $dosen = $this->makeUser('dosen');
        // Reservasi non-approved sengaja milik dosen lain agar tidak muncul
        // sebagai riwayat pribadi dosen yang sedang login.
        $otherDosen = $this->makeUser('dosen');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $dosen->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Reservasi Disetujui Saja',
        ]);

        foreach (['pending', 'rejected', 'cancelled', 'expired'] as $status) {
            Reservation::factory()->create([
                'user_id' => $otherDosen->id,
                'room_id' => $room->id,
                'status' => $status,
                'purpose' => 'Status tidak boleh tampil '.$status,
            ]);
        }

        $response = $this->actingAs($dosen)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Reservasi Disetujui Saja')
            ->assertDontSee('Status tidak boleh tampil pending')
            ->assertDontSee('Status tidak boleh tampil rejected')
            ->assertDontSee('Status tidak boleh tampil cancelled')
            ->assertDontSee('Status tidak boleh tampil expired');

        $paginator = $response->viewData('approvedReservations');
        $this->assertSame(1, $paginator->total());
        $this->assertTrue($paginator->getCollection()->every(fn ($reservation) => $reservation->status === 'approved'));
    }

    public function test_dosen_dashboard_approved_list_search_by_full_and_partial_name(): void
    {
        $viewer = $this->makeUser('dosen');
        $target = $this->makeUser('dosen');
        $target->update(['name' => 'Dr. Ahmad Fauzan']);
        $other = $this->makeUser('dosen');
        $other->update(['name' => 'Dr. Budi Santoso']);

        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $target->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Seminar Hasil Riset Dosen',
        ]);
        Reservation::factory()->create([
            'user_id' => $other->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Kuliah Rutin Pagi',
        ]);

        $full = $this->actingAs($viewer)->get(route('dashboard', ['search' => 'Dr. Ahmad Fauzan']));
        $full->assertOk()
            ->assertSee('Seminar Hasil Riset Dosen')
            ->assertDontSee('Kuliah Rutin Pagi');

        $partial = $this->actingAs($viewer)->get(route('dashboard', ['search' => 'fauzan']));
        $partial->assertOk()
            ->assertSee('Seminar Hasil Riset Dosen')
            ->assertDontSee('Kuliah Rutin Pagi');
    }

    public function test_dosen_dashboard_approved_list_filter_by_building_and_date(): void
    {
        $viewer = $this->makeUser('dosen');
        $owner = $this->makeUser('dosen');

        $buildingA = Building::factory()->create(['name' => 'Gedung Alpha']);
        $buildingB = Building::factory()->create(['name' => 'Gedung Beta']);
        $roomA = Room::factory()->create(['building_id' => $buildingA->id]);
        $roomB = Room::factory()->create(['building_id' => $buildingB->id]);

        Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $roomA->id,
            'status' => 'approved',
            'reservation_date' => '2099-11-11',
            'purpose' => 'Kegiatan Gedung Alpha',
        ]);
        Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $roomB->id,
            'status' => 'approved',
            'reservation_date' => '2099-11-11',
            'purpose' => 'Kegiatan Gedung Beta',
        ]);
        Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $roomA->id,
            'status' => 'approved',
            'reservation_date' => '2099-12-12',
            'purpose' => 'Kegiatan Gedung Alpha Tanggal Lain',
        ]);

        $byBuilding = $this->actingAs($viewer)->get(route('dashboard', ['building' => $buildingB->id]));
        $byBuilding->assertOk()
            ->assertSee('Kegiatan Gedung Beta')
            ->assertDontSee('Kegiatan Gedung Alpha');

        $this->assertSame(1, $byBuilding->viewData('approvalStats')['total_approved']);
        $this->assertSame(1, $byBuilding->viewData('approvalStats')['unique_lecturers']);
        $this->assertSame(1, $byBuilding->viewData('approvalStats')['unique_rooms']);

        $byDate = $this->actingAs($viewer)->get(route('dashboard', ['date' => '2099-12-12']));
        $byDate->assertOk()
            ->assertSee('Kegiatan Gedung Alpha Tanggal Lain')
            ->assertDontSee('Kegiatan Gedung Beta');
    }

    public function test_dosen_dashboard_approved_list_combines_search_with_building_and_date_filters(): void
    {
        $viewer = $this->makeUser('dosen');
        $target = $this->makeUser('dosen');
        $target->update(['name' => 'Dr. Siti Rahmawati']);
        $other = $this->makeUser('dosen');
        $other->update(['name' => 'Dr. Andi Wijaya']);

        $buildingA = Building::factory()->create(['name' => 'Gedung Kombinasi A']);
        $buildingB = Building::factory()->create(['name' => 'Gedung Kombinasi B']);
        $roomA = Room::factory()->create(['building_id' => $buildingA->id]);
        $roomB = Room::factory()->create(['building_id' => $buildingB->id]);

        Reservation::factory()->create([
            'user_id' => $target->id,
            'room_id' => $roomA->id,
            'status' => 'approved',
            'reservation_date' => '2099-11-20',
            'purpose' => 'Kegiatan Kombinasi Cocok',
        ]);
        // Nama cocok, gedung cocok, tetapi tanggal berbeda.
        Reservation::factory()->create([
            'user_id' => $target->id,
            'room_id' => $roomA->id,
            'status' => 'approved',
            'reservation_date' => '2099-11-21',
            'purpose' => 'Kegiatan Kombinasi Tanggal Beda',
        ]);
        // Nama cocok, tanggal cocok, tetapi gedung berbeda.
        Reservation::factory()->create([
            'user_id' => $target->id,
            'room_id' => $roomB->id,
            'status' => 'approved',
            'reservation_date' => '2099-11-20',
            'purpose' => 'Kegiatan Kombinasi Gedung Beda',
        ]);
        // Gedung & tanggal cocok, tetapi nama dosen berbeda.
        Reservation::factory()->create([
            'user_id' => $other->id,
            'room_id' => $roomA->id,
            'status' => 'approved',
            'reservation_date' => '2099-11-20',
            'purpose' => 'Kegiatan Kombinasi Nama Beda',
        ]);

        $response = $this->actingAs($viewer)->get(route('dashboard', [
            'search' => 'Siti',
            'building' => $buildingA->id,
            'date' => '2099-11-20',
        ]));

        $response->assertOk()
            ->assertSee('Kegiatan Kombinasi Cocok')
            ->assertDontSee('Kegiatan Kombinasi Tanggal Beda')
            ->assertDontSee('Kegiatan Kombinasi Gedung Beda')
            ->assertDontSee('Kegiatan Kombinasi Nama Beda');

        $this->assertSame(1, $response->viewData('approvedReservations')->total());
        $this->assertSame(1, $response->viewData('approvalStats')['total_approved']);
    }

    public function test_dosen_dashboard_approved_list_is_paginated(): void
    {
        $dosen = $this->makeUser('dosen');
        $room = Room::factory()->create();

        for ($i = 1; $i <= 15; $i++) {
            Reservation::factory()->create([
                'user_id' => $dosen->id,
                'room_id' => $room->id,
                'status' => 'approved',
                'reservation_date' => sprintf('2099-09-%02d', $i),
            ]);
        }

        $response = $this->actingAs($dosen)->get(route('dashboard'));

        $paginator = $response->viewData('approvedReservations');
        $this->assertSame(15, $paginator->total());
        $this->assertSame(12, $paginator->perPage());
        $this->assertCount(12, $paginator->items());

        $pageTwo = $this->actingAs($dosen)->get(route('dashboard', ['page' => 2]));
        $this->assertCount(3, $pageTwo->viewData('approvedReservations')->items());
    }

    public function test_dosen_dashboard_does_not_expose_other_lecturer_sensitive_data(): void
    {
        $viewer = $this->makeUser('dosen');
        $owner = $this->makeUser('dosen');
        $owner->update([
            'name' => 'Dr. Rahasia Dosen',
            'email' => 'rahasia.dosen@uncok.ac.id',
            'phone' => '081277776666',
            'identity_number' => 'NIDN7777',
        ]);
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Kuliah Tamu Sensitif',
        ]);

        $response = $this->actingAs($viewer)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Dr. Rahasia Dosen')
            ->assertSee('Kuliah Tamu Sensitif')
            ->assertDontSee('rahasia.dosen@uncok.ac.id')
            ->assertDontSee('081277776666')
            ->assertDontSee('NIDN7777');
    }

    public function test_mahasiswa_dashboard_does_not_show_approved_reservations_section(): void
    {
        $student = $this->makeUser('mahasiswa');
        $dosen = $this->makeUser('dosen');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $dosen->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Kuliah Dosen Tidak Untuk Mahasiswa',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.mahasiswa')
            ->assertDontSee('Daftar Ruangan yang Telah Disetujui')
            ->assertDontSee('Kuliah Dosen Tidak Untuk Mahasiswa');
    }

    public function test_admin_dashboard_does_not_show_approved_reservations_section(): void
    {
        $admin = $this->makeUser('admin');
        $dosen = $this->makeUser('dosen');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $dosen->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Kuliah Dosen Tidak Untuk Admin Section',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.admin')
            ->assertDontSee('Daftar Ruangan yang Telah Disetujui');
    }
}

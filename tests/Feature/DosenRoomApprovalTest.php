<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenRoomApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeDosen(string $name = 'Dr. Ahmad Fauzan'): User
    {
        return User::factory()->create([
            'name' => $name,
            'role_id' => Role::where('slug', 'dosen')->firstOrFail()->id,
            'is_active' => true,
        ]);
    }

    private function makeApprovedReservation(User $owner, Room $room, array $overrides = []): Reservation
    {
        return Reservation::factory()->create(array_merge([
            'user_id' => $owner->id,
            'room_id' => $room->id,
            'status' => 'approved',
            'purpose' => 'Kuliah tamu semester ganjil',
        ], $overrides));
    }

    // ── akses ──────────────────────────────────────────────────────────────

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dosen.room-approvals.index'))->assertRedirect(route('login'));
    }

    public function test_dosen_can_view_approved_room_approvals(): void
    {
        $dosen = $this->makeDosen();
        $owner = $this->makeDosen('Dr. Siti Rahmawati');
        $room = Room::factory()->create();
        $reservation = $this->makeApprovedReservation($owner, $room);

        $this->actingAs($dosen)
            ->get(route('dosen.room-approvals.index'))
            ->assertOk()
            ->assertViewIs('dosen.room-approvals.index')
            ->assertSee('Persetujuan Ruangan')
            ->assertSee('Dr. Siti Rahmawati')
            ->assertSee($room->name)
            ->assertSee($reservation->purpose);
    }

    public function test_admin_cannot_view_dosen_room_approvals(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dosen.room-approvals.index'))
            ->assertForbidden();
    }

    public function test_mahasiswa_cannot_view_dosen_room_approvals(): void
    {
        $student = $this->createApprovedStudent(['nim' => '9999000600']);

        $this->actingAs($student)
            ->get(route('dosen.room-approvals.index'))
            ->assertForbidden();
    }

    // ── hanya status approved ──────────────────────────────────────────────

    public function test_only_approved_reservations_are_listed(): void
    {
        $dosen = $this->makeDosen();
        $room = Room::factory()->create();

        $this->makeApprovedReservation($dosen, $room, ['purpose' => 'Rapat kurikulum disetujui']);

        foreach (['pending', 'rejected', 'cancelled', 'expired'] as $status) {
            Reservation::factory()->create([
                'user_id' => $dosen->id,
                'room_id' => $room->id,
                'status' => $status,
                'purpose' => 'Tidak boleh tampil '.$status,
            ]);
        }

        $response = $this->actingAs($dosen)->get(route('dosen.room-approvals.index'));

        $response->assertOk()
            ->assertSee('Rapat kurikulum disetujui')
            ->assertDontSee('Tidak boleh tampil pending')
            ->assertDontSee('Tidak boleh tampil rejected')
            ->assertDontSee('Tidak boleh tampil cancelled')
            ->assertDontSee('Tidak boleh tampil expired');

        $this->assertSame(1, $response->viewData('reservations')->total());
    }

    // ── pencarian nama dosen ───────────────────────────────────────────────

    public function test_search_matches_full_lecturer_name(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();

        $target = $this->makeDosen('Dr. Ahmad Fauzan');
        $other = $this->makeDosen('Dr. Budi Santoso');

        $this->makeApprovedReservation($target, $room, ['purpose' => 'Seminar hasil riset']);
        $this->makeApprovedReservation($other, $room, ['purpose' => 'Kuliah rutin pagi']);

        $response = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['search' => 'Dr. Ahmad Fauzan']));

        $response->assertOk()
            ->assertSee('Seminar hasil riset')
            ->assertDontSee('Kuliah rutin pagi');

        $this->assertSame(1, $response->viewData('reservations')->total());
    }

    public function test_search_matches_partial_lecturer_name(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();

        $target = $this->makeDosen('Dr. Ahmad Fauzan');
        $other = $this->makeDosen('Dr. Budi Santoso');

        $this->makeApprovedReservation($target, $room, ['purpose' => 'Seminar hasil riset']);
        $this->makeApprovedReservation($other, $room, ['purpose' => 'Kuliah rutin pagi']);

        $response = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['search' => 'fauzan']));

        $response->assertOk()
            ->assertSee('Seminar hasil riset')
            ->assertDontSee('Kuliah rutin pagi');
    }

    public function test_search_is_case_insensitive_on_sqlite_like(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();

        $target = $this->makeDosen('Dr. Ahmad Fauzan');
        $this->makeApprovedReservation($target, $room, ['purpose' => 'Seminar hasil riset']);

        $response = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['search' => 'AHMAD']));

        $response->assertOk()->assertSee('Seminar hasil riset');
    }

    public function test_search_with_no_match_shows_empty_state(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();
        $this->makeApprovedReservation($viewer, $room, ['purpose' => 'Kuliah rutin pagi']);

        $response = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['search' => 'Tidak Ada Nama Ini']));

        $response->assertOk()
            ->assertDontSee('Kuliah rutin pagi')
            ->assertSee('Tidak ada reservasi disetujui yang cocok');

        $this->assertSame(0, $response->viewData('reservations')->total());
    }

    // ── filter ─────────────────────────────────────────────────────────────

    public function test_filter_by_date(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();

        $this->makeApprovedReservation($viewer, $room, [
            'reservation_date' => '2099-05-10',
            'purpose' => 'Kegiatan tanggal sepuluh',
        ]);
        $this->makeApprovedReservation($viewer, $room, [
            'reservation_date' => '2099-05-20',
            'purpose' => 'Kegiatan tanggal dua puluh',
        ]);

        $response = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['date' => '2099-05-10']));

        $response->assertOk()
            ->assertSee('Kegiatan tanggal sepuluh')
            ->assertDontSee('Kegiatan tanggal dua puluh');
    }

    public function test_filter_by_building(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');

        $buildingA = Building::factory()->create(['name' => 'Gedung Terpadu A']);
        $buildingB = Building::factory()->create(['name' => 'Gedung Terpadu B']);

        $roomA = Room::factory()->create(['building_id' => $buildingA->id]);
        $roomB = Room::factory()->create(['building_id' => $buildingB->id]);

        $this->makeApprovedReservation($viewer, $roomA, ['purpose' => 'Kegiatan gedung A']);
        $this->makeApprovedReservation($viewer, $roomB, ['purpose' => 'Kegiatan gedung B']);

        $response = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['building' => $buildingB->id]));

        $response->assertOk()
            ->assertSee('Kegiatan gedung B')
            ->assertDontSee('Kegiatan gedung A');
    }

    public function test_search_and_filters_combine(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);

        $target = $this->makeDosen('Dr. Ahmad Fauzan');
        $other = $this->makeDosen('Dr. Budi Santoso');

        $this->makeApprovedReservation($target, $room, [
            'reservation_date' => '2099-07-01',
            'purpose' => 'Kegiatan cocok semua filter',
        ]);
        $this->makeApprovedReservation($target, $room, [
            'reservation_date' => '2099-07-02',
            'purpose' => 'Kegiatan tanggal beda',
        ]);
        $this->makeApprovedReservation($other, $room, [
            'reservation_date' => '2099-07-01',
            'purpose' => 'Kegiatan dosen beda',
        ]);

        $response = $this->actingAs($viewer)->get(route('dosen.room-approvals.index', [
            'search' => 'Fauzan',
            'date' => '2099-07-01',
            'building' => $building->id,
        ]));

        $response->assertOk()
            ->assertSee('Kegiatan cocok semua filter')
            ->assertDontSee('Kegiatan tanggal beda')
            ->assertDontSee('Kegiatan dosen beda');

        $this->assertSame(1, $response->viewData('reservations')->total());
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');

        $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['date' => 'bukan-tanggal']))
            ->assertSessionHasErrors('date');

        $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['building' => 999999]))
            ->assertSessionHasErrors('building');
    }

    // ── pagination ─────────────────────────────────────────────────────────

    public function test_results_are_paginated(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();

        for ($i = 1; $i <= 15; $i++) {
            $this->makeApprovedReservation($viewer, $room, [
                'reservation_date' => sprintf('2099-08-%02d', $i),
                'purpose' => 'Kegiatan urutan '.$i,
            ]);
        }

        $response = $this->actingAs($viewer)->get(route('dosen.room-approvals.index'));

        $response->assertOk();
        $paginator = $response->viewData('reservations');

        $this->assertSame(15, $paginator->total());
        $this->assertSame(12, $paginator->perPage());
        $this->assertCount(12, $paginator->items());
        $this->assertSame(2, $paginator->lastPage());

        $secondPage = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['page' => 2]));

        $secondPage->assertOk();
        $this->assertCount(3, $secondPage->viewData('reservations')->items());
    }

    public function test_pagination_preserves_query_string(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();
        $target = $this->makeDosen('Dr. Ahmad Fauzan');

        for ($i = 1; $i <= 14; $i++) {
            $this->makeApprovedReservation($target, $room, [
                'reservation_date' => sprintf('2099-09-%02d', $i),
            ]);
        }

        $response = $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.index', ['search' => 'Fauzan']));

        $response->assertOk();
        $this->assertStringContainsString('search=Fauzan', $response->viewData('reservations')->nextPageUrl() ?? '');
    }

    // ── halaman detail ─────────────────────────────────────────────────────

    public function test_dosen_can_view_approved_reservation_detail(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $owner = $this->makeDosen('Dr. Ahmad Fauzan');
        $room = Room::factory()->create();
        $reservation = $this->makeApprovedReservation($owner, $room, ['purpose' => 'Kuliah tamu lanjutan']);

        $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.show', $reservation))
            ->assertOk()
            ->assertViewIs('dosen.room-approvals.show')
            ->assertSee('Kuliah tamu lanjutan')
            ->assertSee('Dr. Ahmad Fauzan')
            ->assertSee('Disetujui Admin');
    }

    public function test_detail_rejects_non_approved_reservation(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $viewer->id,
            'room_id' => $room->id,
            'status' => 'pending',
        ]);

        $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.show', $reservation))
            ->assertNotFound();
    }

    // ── proteksi data sensitif ─────────────────────────────────────────────

    public function test_sensitive_lecturer_data_is_not_exposed(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $owner = User::factory()->create([
            'name' => 'Dr. Ahmad Fauzan',
            'role_id' => Role::where('slug', 'dosen')->firstOrFail()->id,
            'email' => 'ahmad.fauzan@uncok.ac.id',
            'phone' => '081299998888',
            'identity_number' => 'NIDN0099',
        ]);
        $room = Room::factory()->create();
        $reservation = $this->makeApprovedReservation($owner, $room);

        $index = $this->actingAs($viewer)->get(route('dosen.room-approvals.index'));
        $index->assertOk()
            ->assertDontSee('ahmad.fauzan@uncok.ac.id')
            ->assertDontSee('081299998888')
            ->assertDontSee('NIDN0099');

        $show = $this->actingAs($viewer)->get(route('dosen.room-approvals.show', $reservation));
        $show->assertOk()
            ->assertDontSee('ahmad.fauzan@uncok.ac.id')
            ->assertDontSee('081299998888')
            ->assertDontSee('NIDN0099');
    }

    public function test_dosen_cannot_approve_or_reject_from_approval_page(): void
    {
        $viewer = $this->makeDosen('Dr. Peninjau');
        $owner = $this->makeDosen('Dr. Ahmad Fauzan');
        $room = Room::factory()->create();
        $reservation = $this->makeApprovedReservation($owner, $room);

        $this->actingAs($viewer)
            ->put(route('reservations.update', $reservation), ['status' => 'rejected', 'rejection_reason' => 'Coba ubah'])
            ->assertForbidden();

        $this->assertSame('approved', $reservation->fresh()->status);

        // Halaman detail tidak menawarkan aksi approve/reject.
        $this->actingAs($viewer)
            ->get(route('dosen.room-approvals.show', $reservation))
            ->assertOk()
            ->assertDontSee('name="status" value="approved"', false)
            ->assertDontSee('Setujui');
    }

    // ── menu ───────────────────────────────────────────────────────────────

    public function test_dosen_dashboard_menu_contains_room_approvals_link(): void
    {
        $dosen = $this->makeDosen();

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Persetujuan Ruangan')
            ->assertSee(route('dosen.room-approvals.index'));
    }

    public function test_admin_dashboard_does_not_show_room_approvals_menu(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Persetujuan Ruangan');
    }
}

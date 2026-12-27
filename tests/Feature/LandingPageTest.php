<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_can_view_landing_page_with_public_navigation(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSee('Sistem Reservasi Ruang Kampus')
            ->assertSee('Selamat Datang di')
            ->assertSee('UNCP')
            ->assertSee('SIRU UC Palopo')
            ->assertSee('Mulai Masuk')
            ->assertSee('Lihat Fasilitas')
            ->assertSee('Fasilitas Unggulan')
            ->assertSee('Ruang Kelas')
            ->assertSee('Laboratorium')
            ->assertSee('Ruang Kapasitas Besar')
            ->assertSee('Cara Kerja')
            ->assertSee('Tentang UNCP Room')
            ->assertSee('id="beranda"', false)
            ->assertSee('href="#fasilitas"', false)
            ->assertSee('href="#panduan"', false)
            ->assertSee('href="#tentang"', false)
            ->assertSee(route('login'), false)
            ->assertSee(route('facilities.index'), false);
    }

    public function test_landing_statistics_and_facility_cards_use_database_values(): void
    {
        $firstBuilding = Building::factory()->create();
        $secondBuilding = Building::factory()->create();

        Room::factory()->for($firstBuilding)->create([
            'type' => Room::TYPE_RUANGAN,
            'capacity' => 45,
        ]);
        Room::factory()->for($firstBuilding)->create([
            'type' => Room::TYPE_RUANGAN,
            'capacity' => 59,
        ]);
        Room::factory()->for($firstBuilding)->create([
            'type' => Room::TYPE_RUANGAN,
            'capacity' => 60,
        ]);
        Room::factory()->for($secondBuilding)->create([
            'type' => Room::TYPE_LABORATORIUM,
            'capacity' => 45,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertViewHas('landingStats', fn (array $stats): bool => $stats === [
                'buildings' => 2,
                'rooms' => 4,
                'laboratories' => 1,
                'users' => 4,
            ])
            ->assertViewHas('landingFacilities', fn (array $facilities): bool => $facilities === [
                'classrooms' => 3,
                'laboratories' => 1,
                'largeRooms' => 1,
                'maxCapacity' => 60,
            ]);
    }

    public function test_landing_page_handles_empty_room_data(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewHas('landingStats', fn (array $stats): bool => $stats === [
                'buildings' => 0,
                'rooms' => 0,
                'laboratories' => 0,
                'users' => 4,
            ])
            ->assertViewHas('landingFacilities', fn (array $facilities): bool => $facilities === [
                'classrooms' => 0,
                'laboratories' => 0,
                'largeRooms' => 0,
                'maxCapacity' => 0,
            ]);
    }

    public function test_authenticated_user_sees_dashboard_action_instead_of_login(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->firstOrFail();

        $response = $this->actingAs($admin)->get('/');

        $response->assertOk()
            ->assertSee(route('dashboard'), false)
            ->assertDontSee(route('login'), false);
    }

    public function test_landing_page_exposes_seo_metadata(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<meta name="description" content="Sistem informasi reservasi ruang kuliah', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('Universitas Cokroaminoto Palopo');
    }
}

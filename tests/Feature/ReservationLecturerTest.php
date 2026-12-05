<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationLecturerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeMahasiswa(): User
    {
        return User::factory()->state(['role_id' => 3])->create();
    }

    public function test_room_lecturers_returns_lecturers_for_same_room_and_day(): void
    {
        $room = Room::factory()->create();

        // Rabu 14:00-16:00 di ruangan ini, pengampu Dr. Andi
        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'rabu',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'lecturer_name' => 'Dr. Andi',
            'is_active' => true,
            'effective_start_date' => now()->subYear(),
            'effective_end_date' => now()->addYear(),
        ]);

        // Pilih tanggal Rabu
        $wednesday = Carbon::today()->next('Wednesday');

        $r = Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => $wednesday->format('Y-m-d'),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);

        $this->assertContains('Dr. Andi', $r->roomLecturers());
    }

    public function test_no_lecturers_when_room_has_no_schedule_that_day(): void
    {
        $room = Room::factory()->create();
        $friday = Carbon::today()->next('Friday');

        $r = Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => $friday->format('Y-m-d'),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);

        $this->assertTrue($r->roomLecturers()->isEmpty());
    }

    public function test_lecturer_names_are_unique_and_deduplicated(): void
    {
        $room = Room::factory()->create();
        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'rabu',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'lecturer_name' => 'Prof. Budi',
            'is_active' => true,
            'effective_start_date' => now()->subYear(),
            'effective_end_date' => now()->addYear(),
        ]);
        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'rabu',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'lecturer_name' => 'Prof. Budi',
            'is_active' => true,
            'effective_start_date' => now()->subYear(),
            'effective_end_date' => now()->addYear(),
        ]);

        $wednesday = Carbon::today()->next('Wednesday');
        $r = Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => $wednesday->format('Y-m-d'),
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
        ]);

        $names = $r->roomLecturers();
        $this->assertCount(1, $names);
        $this->assertSame('Prof. Budi', $names[0]);
    }

    public function test_room_lecturers_endpoint_returns_lecturers_and_schedules(): void
    {
        $user = $this->makeMahasiswa();
        $room = Room::factory()->create();

        Schedule::factory()->create([
            'room_id' => $room->id,
            'day' => 'rabu',
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'subject_name' => 'Basis Data',
            'lecturer_name' => 'Dr. Andi',
            'is_active' => true,
            'effective_start_date' => now()->subYear(),
            'effective_end_date' => now()->addYear(),
        ]);

        $wednesday = Carbon::today()->next('Wednesday');

        $this->actingAs($user)
            ->get(route('reservations.room-lecturers', [
                'room_id' => $room->id,
                'date' => $wednesday->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertJson([
                'lecturers' => ['Dr. Andi'],
                'schedules' => [[
                    'subject' => 'Basis Data',
                    'lecturer' => 'Dr. Andi',
                    'start_time' => '14:00',
                    'end_time' => '16:00',
                ]],
            ]);
    }

    public function test_room_lecturers_endpoint_returns_empty_without_valid_params(): void
    {
        $user = $this->makeMahasiswa();

        $this->actingAs($user)
            ->get(route('reservations.room-lecturers', ['room_id' => 1]))
            ->assertOk()
            ->assertJson(['lecturers' => [], 'schedules' => []]);
    }

    public function test_lecturer_name_field_is_saved_on_reservation(): void
    {
        $user = $this->makeMahasiswa();
        $room = Room::factory()->create();

        $this->actingAs($user)
            ->post(route('reservations.store'), [
                'room_id' => $room->id,
                'reservation_date' => now()->addDays(2)->format('Y-m-d'),
                'start_time' => '08:00',
                'end_time' => '10:00',
                'purpose' => 'Kegiatan perkuliahan',
                'participant_count' => 20,
                'lecturer_name' => 'Dr. Andi',
            ]);

        $this->assertDatabaseHas('reservations', [
            'room_id' => $room->id,
            'lecturer_name' => 'Dr. Andi',
        ]);
    }
}

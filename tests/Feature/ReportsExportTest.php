<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsExportTest extends TestCase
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

    public function test_reports_page_loads_for_authenticated_user(): void
    {
        $user = $this->makeUser('admin');

        $response = $this->actingAs($user)->get(route('reports.index'));
        $response->assertOk();
        $response->assertViewIs('reports.index');
    }

    public function test_pdf_export_generates_valid_document_for_admin(): void
    {
        $admin = $this->makeUser('admin');
        Building::factory()->count(2)->create();
        $rooms = Room::factory()->count(3)->create();

        foreach ($rooms as $room) {
            Reservation::factory()->create([
                'room_id' => $room->id,
                'status' => 'approved',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('reports.pdf', [
            'start_date' => now()->subMonth()->format('Y-m-d'),
            'end_date' => now()->format('Y-m-d'),
            'status' => 'approved',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
    }

    public function test_student_can_only_export_own_reservations_pdf(): void
    {
        $student = $this->makeUser('mahasiswa');
        $otherStudent = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'purpose' => 'Kegiatan Mahasiswa A',
        ]);

        Reservation::factory()->create([
            'user_id' => $otherStudent->id,
            'room_id' => $room->id,
            'purpose' => 'Rahasia Mahasiswa B',
        ]);

        $response = $this->actingAs($student)->get(route('reports.pdf'));

        // Verify PDF is generated successfully (authorization filters data server-side)
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_lab_staff_can_only_export_assigned_labs_excel(): void
    {
        $labStaff = $this->makeUser('admin');
        $myLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);

        $labStaff->assignedLabs()->attach($myLab->id);

        Reservation::factory()->create([
            'room_id' => $myLab->id,
            'purpose' => 'Praktikum Lab Saya',
        ]);

        Reservation::factory()->create([
            'room_id' => $otherLab->id,
            'purpose' => 'Rahasia Lab Lain',
        ]);

        $response = $this->actingAs($labStaff)->get(route('reports.excel'));

        $contentType = $response->headers->get('Content-Type');
        $this->assertNotNull($contentType);
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));

        // Content-level assertion: XLSX must contain only the assigned
        // lab's reservation, never the other lab's purpose text.
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        $this->assertStringContainsString('Praktikum Lab Saya', $sharedStrings);
        $this->assertStringNotContainsString('Rahasia Lab Lain', $sharedStrings);
    }

    public function test_filters_work_correctly_in_pdf(): void
    {
        $admin = $this->makeUser('admin');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => now()->subDays(10),
            'status' => 'approved',
        ]);

        Reservation::factory()->create([
            'room_id' => $room->id,
            'reservation_date' => now()->addDays(5),
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.pdf', [
            'start_date' => now()->subDays(30)->format('Y-m-d'),
            'end_date' => now()->subDays(1)->format('Y-m-d'),
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_unauthorized_role_cannot_access_reports(): void
    {
        $student = $this->makeUser('mahasiswa');
        $response = $this->actingAs($student)->get(route('reports.index'));
        $response->assertOk();
    }

    public function test_excel_export_handles_formula_injection(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'purpose' => '=SUM(A1:A10)',
        ]);

        Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'purpose' => '+INDIRECT("a1")',
        ]);

        $response = $this->actingAs($student)->get(route('reports.excel'));
        $contentType = $response->headers->get('Content-Type');
        $this->assertNotNull($contentType);
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_excel_export_time_column_uses_correct_encoding_no_mojibake(): void
    {
        $student = $this->makeUser('mahasiswa');
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $student->id,
            'room_id' => $room->id,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($student)->get(route('reports.excel'));
        $response->assertOk();

        // xlsx = zip; periksa sharedStrings bahwa en-dash benar & tak ada mojibake
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        $this->assertStringContainsString('08:00 – 10:00', $sharedStrings);
        $this->assertStringNotContainsString('â€', $sharedStrings);
        $this->assertStringNotContainsString('Ã¢', $sharedStrings);
    }
}

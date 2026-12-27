<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\MaintenanceCategory;
use App\Models\MaintenanceReport;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Notifications\MaintenanceReportNotification;
use Database\Factories\MaintenanceReportFactory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        MaintenanceCategory::factory()->count(5)->create();
        MaintenanceReportFactory::beginBatch();
    }

    private function makeUser(string $roleSlug): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function createReport(array $overrides = []): MaintenanceReport
    {
        $reporter = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        return MaintenanceReport::factory()->create(array_merge([
            'user_id' => $reporter->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
        ], $overrides));
    }

    public function test_create_page_renders_old_room_id_safely(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);

        $response = $this->actingAs($student)
            ->withSession(['_old_input' => [
                'building_id' => $building->id,
                'room_id' => $room->id,
            ]])
            ->get(route('maintenance-reports.create'));

        $response->assertOk()
            ->assertViewIs('maintenance-reports.create')
            ->assertDontSee("if('{{ old('room_id') }}'", false)
            ->assertSee('r.id) opt.selected = true', false);
    }

    public function test_guest_cannot_access_maintenance_reports(): void
    {
        $this->get(route('maintenance-reports.index'))
            ->assertRedirect(route('login'));

        $this->get(route('maintenance-reports.create'))
            ->assertRedirect(route('login'));
    }

    public function test_mahasiswa_can_list_own_reports(): void
    {
        $student = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($student)->create();

        $this->actingAs($student)
            ->get(route('maintenance-reports.index'))
            ->assertOk()
            ->assertSee($report->report_number);
    }

    public function test_student_sees_only_own_reports(): void
    {
        $studentA = $this->makeUser('mahasiswa');
        $studentB = $this->makeUser('mahasiswa');
        $reportA = MaintenanceReport::factory()->for($studentA)->create();
        $reportB = MaintenanceReport::factory()->for($studentB)->create();

        $this->actingAs($studentA)
            ->get(route('maintenance-reports.index'))
            ->assertSee($reportA->report_number)
            ->assertDontSee($reportB->report_number);
    }

    public function test_admin_can_see_all_reports(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($student)->create();

        $this->actingAs($admin)
            ->get(route('maintenance-reports.index'))
            ->assertSee($report->report_number);
    }

    public function test_admin_without_lab_assignment_can_manage_all_reports(): void
    {
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $admin = $this->makeUser('admin');

        $otherRoom = Room::factory()->create(['building_id' => Building::factory()->create()->id]);
        $reportOwn = MaintenanceReport::factory()->for($admin)->create(['room_id' => $room->id]);
        $reportOther = MaintenanceReport::factory()->create(['room_id' => $otherRoom->id]);

        $this->actingAs($admin)
            ->get(route('maintenance-reports.index'))
            ->assertSee($reportOwn->report_number)
            ->assertSee($reportOther->report_number);
    }

    public function test_mahasiswa_can_create_report(): void
    {
        Storage::fake('public');
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $file = UploadedFile::fake()->image('damage.jpg')->size(1024);

        $response = $this->actingAs($student)->post(route('maintenance-reports.store'), [
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'facility_name' => 'AC Split',
            'title' => 'AC tidak dingin',
            'description' => 'AC berisik dan tidak mendinginkan ruangan.',
            'priority' => 'high',
            'photos' => [$file],
        ]);

        $response->assertRedirect(route('maintenance-reports.show', MaintenanceReport::first()));

        $report = MaintenanceReport::where('user_id', $student->id)->first();
        $this->assertEquals('pending_verification', $report->status);
        $this->assertEquals('high', $report->priority);
        $this->assertNotNull($report->report_number);

        Storage::disk('public')->assertExists('maintenance-photos/'.$file->hashName());
    }

    public function test_dosen_can_create_report(): void
    {
        Storage::fake('public');
        $dosen = $this->makeUser('dosen');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $response = $this->actingAs($dosen)->post(route('maintenance-reports.store'), [
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'Lampu mati',
            'description' => 'Lampu ruangan padam.',
            'priority' => 'medium',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('maintenance_reports', [
            'user_id' => $dosen->id,
            'status' => 'pending_verification',
        ]);
    }

    public function test_store_validation_fails_without_required_fields(): void
    {
        $student = $this->makeUser('mahasiswa');

        $response = $this->actingAs($student)->post(route('maintenance-reports.store'), []);

        $response->assertSessionHasErrors(['building_id', 'room_id', 'category_id', 'title', 'description', 'priority']);
    }

    public function test_petugas_lab_can_update_and_change_status(): void
    {
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id, 'type' => 'laboratorium']);
        $reporter = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $room->id]);
        $petugas = $this->makeUser('admin');
        $petugas->assignedLabs()->attach($room);

        $response = $this->actingAs($petugas)->put(route('maintenance-reports.update', $report), [
            'status' => 'verified',
        ]);

        $response->assertRedirect(route('maintenance-reports.show', $report));
        $report->refresh();
        $this->assertEquals('verified', $report->status);

        $this->assertDatabaseHas('maintenance_status_histories', [
            'maintenance_report_id' => $report->id,
            'from_status' => 'pending_verification',
            'to_status' => 'verified',
            'user_id' => $petugas->id,
        ]);
    }

    public function test_admin_can_complete_report_with_resolution_notes(): void
    {
        $reporter = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($reporter)->create();
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->put(route('maintenance-reports.update', $report), [
            'status' => 'completed',
            'resolution_notes' => 'AC telah diperbaiki dan diganti kompresornya.',
        ]);

        $response->assertRedirect();
        $report->refresh();
        $this->assertEquals('completed', $report->status);
        $this->assertNotNull($report->resolved_at);
        $this->assertEquals('AC telah diperbaiki dan diganti kompresornya.', $report->resolution_notes);
    }

    public function test_rejected_report_requires_reason(): void
    {
        $admin = $this->makeUser('admin');
        $report = MaintenanceReport::factory()->create();

        $response = $this->actingAs($admin)->put(route('maintenance-reports.update', $report), [
            'status' => 'rejected',
            'rejection_reason' => '',
        ]);

        $response->assertSessionHasErrors('rejection_reason');
    }

    public function test_completed_report_requires_resolution_notes(): void
    {
        $admin = $this->makeUser('admin');
        $report = MaintenanceReport::factory()->create();

        $response = $this->actingAs($admin)->put(route('maintenance-reports.update', $report), [
            'status' => 'completed',
            'resolution_notes' => '',
        ]);

        $response->assertSessionHasErrors('resolution_notes');
    }

    public function test_assigned_to_must_be_authorized_admin_for_report_room(): void
    {
        $assignedLab = Room::factory()->create(['type' => 'laboratorium']);
        $otherLab = Room::factory()->create(['type' => 'laboratorium']);
        $reporter = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($reporter)->pendingVerification()->create(['room_id' => $assignedLab->id]);

        $global = $this->makeUser('admin');
        $assignedOfficer = $this->makeUser('admin');
        $assignedOfficer->assignedLabs()->attach($assignedLab->id);
        $otherOfficer = $this->makeUser('admin');
        $otherOfficer->assignedLabs()->attach($otherLab->id);
        $mahasiswa = $this->makeUser('mahasiswa');

        // Non-admin and out-of-scope officer are rejected.
        $this->actingAs($global)->put(route('maintenance-reports.update', $report), [
            'status' => 'verified',
            'assigned_to' => $mahasiswa->id,
        ])->assertSessionHasErrors('assigned_to');

        $this->actingAs($global)->put(route('maintenance-reports.update', $report), [
            'status' => 'verified',
            'assigned_to' => $otherOfficer->id,
        ])->assertSessionHasErrors('assigned_to');

        $this->assertNull($report->fresh()->assigned_to);

        // Assigned officer is accepted.
        $this->actingAs($global)->put(route('maintenance-reports.update', $report), [
            'status' => 'verified',
            'assigned_to' => $assignedOfficer->id,
        ])->assertRedirect(route('maintenance-reports.show', $report));

        $this->assertSame($assignedOfficer->id, $report->fresh()->assigned_to);
    }

    public function test_student_cannot_update_other_students_report(): void
    {
        $studentA = $this->makeUser('mahasiswa');
        $studentB = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($studentA)->create();

        $this->actingAs($studentB)
            ->put(route('maintenance-reports.update', $report), ['status' => 'completed'])
            ->assertForbidden();
    }

    public function test_show_preserves_ownership_boundary(): void
    {
        $studentA = $this->makeUser('mahasiswa');
        $studentB = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($studentA)->create();

        $this->actingAs($studentB)
            ->get(route('maintenance-reports.show', $report))
            ->assertForbidden();
    }

    public function test_admin_can_delete_report(): void
    {
        $reporter = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($reporter)->create();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->delete(route('maintenance-reports.destroy', $report))
            ->assertRedirect(route('maintenance-reports.index'));

        $this->assertDatabaseMissing('maintenance_reports', ['id' => $report->id]);
    }

    public function test_student_can_delete_only_pending_report_they_created(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $report = MaintenanceReport::createAtomic([
            'user_id' => $student->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'AC bocor',
            'description' => 'Air menetes dari unit AC.',
            'priority' => 'high',
        ]);

        $this->actingAs($student)
            ->delete(route('maintenance-reports.destroy', $report))
            ->assertRedirect();

        $this->assertDatabaseMissing('maintenance_reports', ['id' => $report->id]);
    }

    public function test_student_cannot_delete_non_pending_or_others_report(): void
    {
        $studentA = $this->makeUser('mahasiswa');
        $studentB = $this->makeUser('mahasiswa');
        $report = MaintenanceReport::factory()->for($studentA)->completed()->create();

        $this->actingAs($studentB)
            ->delete(route('maintenance-reports.destroy', $report))
            ->assertForbidden();
    }

    public function test_notification_sent_on_report_creation(): void
    {
        Storage::fake('public');
        Notification::fake();

        $student = $this->makeUser('mahasiswa');
        $admin = $this->makeUser('admin');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $this->actingAs($student)->post(route('maintenance-reports.store'), [
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'AC rusak',
            'description' => 'Tidak dingin',
            'priority' => 'high',
        ]);

        Notification::assertSentTo($admin, MaintenanceReportNotification::class, function ($notification) {
            return $notification->actionType === 'created';
        });
    }

    public function test_category_index_accessible_by_admin(): void
    {
        $admin = $this->makeUser('admin');
        MaintenanceCategory::factory()->create();

        $this->actingAs($admin)
            ->get(route('maintenance-categories.index'))
            ->assertOk();
    }

    public function test_category_crud_works(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->post(route('maintenance-categories.store'), [
            'name' => 'Televisi',
            'description' => 'Kerusakan TV ruangan',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('maintenance-categories.index'));
        $this->assertDatabaseHas('maintenance_categories', ['name' => 'Televisi']);

        $cat = MaintenanceCategory::where('slug', 'televisi')->first();
        $this->actingAs($admin)->put(route('maintenance-categories.update', $cat), [
            'name' => 'Televisi LED',
            'description' => 'Updated',
            'is_active' => false,
        ]);

        $cat->refresh();
        $this->assertEquals('Televisi LED', $cat->name);
        $this->assertFalse($cat->is_active);
    }

    // ── S-1: Race Condition & Sequence Tests ─────────────────────────────────

    public function test_sequential_create_atomic_produces_unique_numbers(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $numbers = [];
        for ($i = 0; $i < 10; $i++) {
            $report = MaintenanceReport::createAtomic([
                'user_id' => $student->id,
                'building_id' => $building->id,
                'room_id' => $room->id,
                'category_id' => $category->id,
                'title' => 'Sequential report '.($i + 1),
                'description' => 'Test unique numbers.',
                'priority' => 'medium',
            ]);
            $numbers[] = $report->report_number;
        }

        $unique = array_unique($numbers);
        $this->assertCount(10, $unique, 'Sepuluh laporan berurutan harus memiliki nomor unik');

        foreach ($numbers as $num) {
            $this->assertMatchesRegularExpression(
                '/^MNT-\d{8}-\d{4}$/',
                $num,
                'Format report_number harus MNT-YYYYMMDD-NNNN'
            );
        }
    }

    public function test_create_atomic_sequence_is_consecutive_with_no_gaps(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $r1 = MaintenanceReport::createAtomic([
            'user_id' => $student->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'First',
            'description' => 'First report.',
            'priority' => 'low',
        ]);

        $r2 = MaintenanceReport::createAtomic([
            'user_id' => $student->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'Second',
            'description' => 'Second report.',
            'priority' => 'low',
        ]);

        $suffix1 = (int) substr($r1->report_number, -4);
        $suffix2 = (int) substr($r2->report_number, -4);

        $this->assertSame($suffix2, $suffix1 + 1,
            'Nomor urutan harus berturut-turut tanpa jarak');
    }

    public function test_direct_duplicate_report_number_throws_unique_constraint_exception(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $first = MaintenanceReport::createAtomic([
            'user_id' => $student->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'Original',
            'description' => 'Original report.',
            'priority' => 'low',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        MaintenanceReport::create([
            'report_number' => $first->report_number,
            'user_id' => $student->id,
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'Duplicate',
            'description' => 'Should fail.',
            'priority' => 'low',
        ]);
    }

    public function test_factory_and_createatomic_produce_no_collisions(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        // Create some reports via factory (uses its own count-based generator)
        $factoryReports = MaintenanceReport::factory()
            ->for($student)
            ->count(3)
            ->create([
                'building_id' => $building->id,
                'room_id' => $room->id,
                'category_id' => $category->id,
            ]);

        // Create some via createAtomic (uses sequence table)
        $atomicReports = [];
        for ($i = 0; $i < 3; $i++) {
            $atomicReports[] = MaintenanceReport::createAtomic([
                'user_id' => $student->id,
                'building_id' => $building->id,
                'room_id' => $room->id,
                'category_id' => $category->id,
                'title' => 'Atomic '.$i,
                'description' => 'Atomic test.',
                'priority' => 'low',
            ]);
        }

        $allNumbers = [
            ...$factoryReports->map(fn ($r) => $r->report_number)->toArray(),
            ...array_map(fn ($r) => $r->report_number, $atomicReports),
        ];
        $unique = array_unique($allNumbers);

        $this->assertCount(count($allNumbers), $unique,
            'Factory dan createAtomic tidak boleh menghasilkan duplikat');
    }

    public function test_factory_batch_produces_unique_numbers(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        $reports = MaintenanceReport::factory()
            ->for($student)
            ->count(5)
            ->create([
                'building_id' => $building->id,
                'room_id' => $room->id,
                'category_id' => $category->id,
            ]);

        $numbers = $reports->map(fn ($r) => $r->report_number)->toArray();
        $unique = array_unique($numbers);

        $this->assertCount(5, $unique, 'Lima laporan factory batch harus memiliki nomor unik');
        $this->assertSameSize($numbers, $unique, 'Tidak ada duplikat dalam batch factory');
    }

    public function test_rollback_sequence_when_insert_fails(): void
    {
        $student = $this->makeUser('mahasiswa');
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);
        $category = MaintenanceCategory::factory()->create();

        // Grab current sequence counter before any insert
        $today = now()->toDateString();
        $before = DB::table('maintenance_sequence_numbers')
            ->where('sequence_date', $today)
            ->value('last_number');

        // Force a foreign-key failure by using a non-existent user_id.
        // The atomic transaction should roll back the sequence increment.
        $this->expectException(QueryException::class);

        MaintenanceReport::createAtomic([
            'user_id' => 999999, // nonexistent
            'building_id' => $building->id,
            'room_id' => $room->id,
            'category_id' => $category->id,
            'title' => 'Will fail',
            'description' => 'FK violation expected.',
            'priority' => 'low',
        ]);

        // After rollback the sequence counter must be unchanged
        $after = DB::table('maintenance_sequence_numbers')
            ->where('sequence_date', $today)
            ->value('last_number');

        $this->assertSame($before, $after,
            'Sequence counter harus tetap sama ketika INSERT gagal (rollback)');
    }
}

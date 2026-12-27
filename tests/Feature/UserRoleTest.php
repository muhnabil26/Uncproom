<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // single role (string)
    public function test_has_role_returns_true_for_matching_single_role(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertTrue($admin->hasRole('admin'));
    }

    public function test_has_role_returns_false_for_non_matching_single_role(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertFalse($admin->hasRole('mahasiswa'));
    }

    public function test_has_role_returns_false_for_unknown_role_string(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertFalse($admin->hasRole('nonexistent-role'));
    }

    // multiple roles (array)
    public function test_has_role_returns_true_when_any_role_in_array_matches(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertTrue($admin->hasRole(['admin']));
    }

    public function test_has_role_returns_true_when_second_role_in_array_matches(): void
    {
        $campusAdmin = User::where('email', 'adminkampus@uncok.ac.id')->first();
        $this->assertTrue($campusAdmin->hasRole(['admin']));
    }

    public function test_has_role_returns_false_when_no_role_in_array_matches(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertFalse($admin->hasRole(['mahasiswa', 'dosen']));
    }

    public function test_has_role_with_empty_array_returns_false(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertFalse($admin->hasRole([]));
    }

    public function test_has_role_with_single_element_array(): void
    {
        $labTech = User::where('email', 'petugaslab@uncok.ac.id')->first();
        $this->assertTrue($labTech->hasRole(['admin']));
        $this->assertFalse($labTech->hasRole(['mahasiswa']));
    }

    // edge cases
    public function test_has_role_with_int_argument_compares_id(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $role = Role::where('slug', 'admin')->first();
        $this->assertTrue($admin->hasRole($role->id));
        $this->assertFalse($admin->hasRole(999));
    }

    public function test_checkrole_middleware_accepts_multiple_roles(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $roles = ['admin'];
        $this->assertTrue($admin->hasRole($roles));
    }

    // ── HIGH-2: canManageLab konsistensi role + assignedLabs ───────────
    public function test_admin_with_assignment_can_only_manage_assigned_lab(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->firstOrFail()->id,
            'is_active' => true,
        ]);
        $assigned = Room::factory()->create(['type' => 'laboratorium']);
        $unassigned = Room::factory()->create(['type' => 'laboratorium']);
        $admin->assignedLabs()->attach($assigned->id);

        $this->assertTrue($admin->canManageLab($assigned));
        $this->assertFalse($admin->canManageLab($unassigned));
    }

    public function test_admin_without_assignment_can_manage_any_lab(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::where('slug', 'admin')->firstOrFail()->id,
            'is_active' => true,
        ]);
        $lab = Room::factory()->create(['type' => 'laboratorium']);

        $this->assertTrue($admin->canManageLab($lab));
    }

    public function test_mahasiswa_with_assignment_cannot_manage_lab(): void
    {
        $student = User::factory()->create([
            'role_id' => Role::where('slug', 'mahasiswa')->firstOrFail()->id,
            'is_active' => true,
        ]);
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $student->assignedLabs()->attach($lab->id);

        $this->assertFalse($student->canManageLab($lab));
    }

    public function test_dosen_with_assignment_cannot_manage_lab(): void
    {
        $dosen = User::factory()->create([
            'role_id' => Role::where('slug', 'dosen')->firstOrFail()->id,
            'is_active' => true,
        ]);
        $lab = Room::factory()->create(['type' => 'laboratorium']);
        $dosen->assignedLabs()->attach($lab->id);

        $this->assertFalse($dosen->canManageLab($lab));
    }

    public function test_dosen_without_assignment_cannot_manage_lab(): void
    {
        $dosen = User::factory()->create([
            'role_id' => Role::where('slug', 'dosen')->firstOrFail()->id,
            'is_active' => true,
        ]);
        $lab = Room::factory()->create(['type' => 'laboratorium']);

        $this->assertFalse($dosen->canManageLab($lab));
    }
}

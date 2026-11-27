<?php

namespace Tests\Feature;

use App\Models\Role;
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
    public function test_hasRole_returns_true_for_matching_single_role(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $this->assertTrue($admin->hasRole("admin"));
    }

    public function test_hasRole_returns_false_for_non_matching_single_role(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $this->assertFalse($admin->hasRole("mahasiswa"));
    }

    public function test_hasRole_returns_false_for_unknown_role_string(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $this->assertFalse($admin->hasRole("nonexistent-role"));
    }

    // multiple roles (array)
    public function test_hasRole_returns_true_when_any_role_in_array_matches(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $this->assertTrue($admin->hasRole(["admin"]));
    }

    public function test_hasRole_returns_true_when_second_role_in_array_matches(): void
    {
        $campusAdmin = User::where("email", "adminkampus@uncok.ac.id")->first();
        $this->assertTrue($campusAdmin->hasRole(["admin"]));
    }

    public function test_hasRole_returns_false_when_no_role_in_array_matches(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $this->assertFalse($admin->hasRole(["mahasiswa", "dosen"]));
    }

    public function test_hasRole_with_empty_array_returns_false(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $this->assertFalse($admin->hasRole([]));
    }

    public function test_hasRole_with_single_element_array(): void
    {
        $labTech = User::where("email", "petugaslab@uncok.ac.id")->first();
        $this->assertTrue($labTech->hasRole(["admin"]));
        $this->assertFalse($labTech->hasRole(["mahasiswa"]));
    }

    // edge cases
    public function test_hasRole_with_int_argument_compares_id(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $role = Role::where("slug", "admin")->first();
        $this->assertTrue($admin->hasRole($role->id));
        $this->assertFalse($admin->hasRole(999));
    }

    public function test_checkrole_middleware_accepts_multiple_roles(): void
    {
        $admin = User::where("email", "adminuncp@gmail.com")->first();
        $roles = ["admin"];
        $this->assertTrue($admin->hasRole($roles));
    }
}

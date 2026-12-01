<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_must_change_password_redirects_to_change_password_form(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->assertTrue($student->must_change_password);

        $this->actingAs($student);
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('auth.change-password.edit'));
    }

    public function test_change_password_form_renders_correctly(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        $response = $this->get(route('auth.change-password.edit'));
        $response->assertStatus(200);
        $response->assertViewIs('auth.change-password');
    }

    public function test_change_password_requires_new_and_confirm(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $originalHash = $student->password;
        $this->actingAs($student);

        // Post empty body — validation should fail, redirect back
        $response = $this->post(route('auth.change-password.update'), []);
        $response->assertRedirect();

        // Password must NOT have been changed
        $student->refresh();
        $this->assertEquals($originalHash, $student->password);
    }

    public function test_change_password_form_uses_six_character_minimum(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        $response = $this->get(route('auth.change-password.edit'));

        $response->assertOk();
        $response->assertSee('name="password" id="password" required minlength="6"', false);
        $response->assertSee('name="password_confirmation" id="password_confirmation" required minlength="6"', false);
        $response->assertDontSee('minlength="12"', false);
    }

    public function test_change_password_minimum_6_characters_enforced(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        $response = $this->post(route('auth.change-password.update'), [
            'password' => 'shrt',
            'password_confirmation' => 'shrt',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_six_character_new_password_accepted(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        $response = $this->post(route('auth.change-password.update'), [
            'password' => 'new6!!',
            'password_confirmation' => 'new6!!',
        ]);

        $response->assertRedirect(route('dashboard'));

        $student->refresh();
        $this->assertTrue(Hash::check('new6!!', $student->password));
        $this->assertFalse($student->must_change_password);
    }

    public function test_password_mismatch_rejected(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        $response = $this->post(route('auth.change-password.update'), [
            'password' => 'longnewpassword123',
            'password_confirmation' => 'differentpassword12',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_same_password_as_current_rejected(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);
        $currentPw = 'studentpass123';

        $response = $this->post(route('auth.change-password.update'), [
            'password' => $currentPw,
            'password_confirmation' => $currentPw,
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_successful_change_updates_hash(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);
        $oldHash = $student->password;

        $newPw = 'NewSecurePass123!';
        $this->post(route('auth.change-password.update'), [
            'password' => $newPw,
            'password_confirmation' => $newPw,
        ]);

        $student->refresh();
        $this->assertNotEquals($oldHash, $student->password);
        $this->assertTrue(Hash::check($newPw, $student->password));
    }

    public function test_successful_change_clears_must_change_flag(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);
        $this->assertTrue($student->must_change_password);

        $this->post(route('auth.change-password.update'), [
            'password' => 'NewSecurePass123!',
            'password_confirmation' => 'NewSecurePass123!',
        ]);

        $student->refresh();
        $this->assertFalse($student->must_change_password);
    }

    public function test_change_password_allows_access_to_dashboard(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        // First change password
        $this->post(route('auth.change-password.update'), [
            'password' => 'NewSecurePass123!',
            'password_confirmation' => 'NewSecurePass123!',
        ]);

        // Now dashboard should be accessible
        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
    }

    public function test_user_without_flag_accesses_dashboard_directly(): void
    {
        // Admin has no must_change_password flag
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertDontSee('Ubah Password Baru');
    }

    public function test_full_approval_then_login_then_change_flow(): void
    {
        $registrationPassword = 'RegistrationFlow123!';
        $student = User::factory()->create([
            'name' => 'Full Flow Student',
            'nim' => '9999100001',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => true,
            'must_change_password' => false,
            'password' => $registrationPassword,
            'email' => null,
        ]);
        $passwordBefore = $student->password;

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $this->get(route('admin.student-verifications.index'));
        $this->post(route('admin.student-verifications.approve', $student));

        $student->refresh();
        $this->assertTrue($student->is_verified === true, 'is_verified should be true after approve');
        $this->assertTrue($student->has_password === true, 'has_password should stay true');
        $this->assertFalse($student->must_change_password, 'approval must not force a password change');
        $this->assertEquals($admin->id, $student->approved_by, 'approved_by should be set');
        $this->assertSame($passwordBefore, $student->password, 'approval must preserve the registration password');

        $this->post(route('logout'));
        $this->assertGuest();

        $loginResp = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => $registrationPassword,
        ]);
        $loginResp->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student->fresh());

        $this->get(route('dashboard'))->assertOk();

        $changeResp = $this->post(route('auth.change-password.update'), [
            'password' => 'MyNewPassword123!',
            'password_confirmation' => 'MyNewPassword123!',
        ]);
        $changeResp->assertRedirect(route('dashboard'));

        $this->post(route('logout'));
        $relogin = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => 'MyNewPassword123!',
        ]);
        $relogin->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student->fresh());
    }

    public function test_change_password_route_excluded_from_middleware_loop(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->assertTrue($student->must_change_password);
        $this->actingAs($student);

        // GET change-password should NOT redirect to itself (no loop)
        $response = $this->get(route('auth.change-password.edit'));
        $response->assertStatus(200);
    }
}

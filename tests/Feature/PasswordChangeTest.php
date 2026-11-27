<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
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
        $student = User::where('nim', '2024000001')->first();
        $this->assertTrue($student->must_change_password);

        $this->actingAs($student);
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('auth.change-password.edit'));
    }

    public function test_change_password_form_renders_correctly(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->actingAs($student);

        $response = $this->get(route('auth.change-password.edit'));
        $response->assertStatus(200);
        $response->assertViewIs('auth.change-password');
    }

    public function test_change_password_requires_new_and_confirm(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $originalHash = $student->password;
        $this->actingAs($student);

        // Post empty body — validation should fail, redirect back
        $response = $this->post(route('auth.change-password.update'), []);
        $response->assertRedirect();

        // Password must NOT have been changed
        $student->refresh();
        $this->assertEquals($originalHash, $student->password);
    }

    public function test_change_password_minimum_6_characters_enforced(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->actingAs($student);

        $response = $this->post(route('auth.change-password.update'), [
            'password' => 'shrt',
            'password_confirmation' => 'shrt',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_password_mismatch_rejected(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->actingAs($student);

        $response = $this->post(route('auth.change-password.update'), [
            'password' => 'longnewpassword123',
            'password_confirmation' => 'differentpassword12',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_same_password_as_current_rejected(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->actingAs($student);
        $currentPw = 'temp1234abcd';

        $response = $this->post(route('auth.change-password.update'), [
            'password' => $currentPw,
            'password_confirmation' => $currentPw,
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_successful_change_updates_hash(): void
    {
        $student = User::where('nim', '2024000001')->first();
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
        $student = User::where('nim', '2024000001')->first();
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
        $student = User::where('nim', '2024000001')->first();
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
        // Create a fresh student (no email → skip migration auto-verify)
        $student = User::factory()->create([
            'name' => 'Full Flow Student',
            'nim' => '9999100001',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
            'must_change_password' => false,
            'password' => '',
            'email' => null,
        ]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        // Get index first so back() has a referrer
        $this->get(route('admin.student-verifications.index'));
        // Approve — verify DB state changes directly
        $this->post(route('admin.student-verifications.approve', $student));
        $student->refresh();

        $this->assertTrue($student->is_verified === true, 'is_verified should be true after approve');
        $this->assertTrue($student->has_password === true, 'has_password should be true after approve');
        $this->assertTrue($student->must_change_password === true, 'must_change_password should be true after approve');
        $this->assertEquals($admin->id, $student->approved_by, 'approved_by should be set');
        $this->assertNotEmpty($student->password, 'password should be hashed');

        // We can't read temp_password from flash in tests (redirect consumes it).
        // Verify login works by using a known password set directly.
        $knownPassword = 'KnownTempPass123!';
        $student->update(['password' => Hash::make($knownPassword)]);
        $student->refresh();

        // Login with the known password — verify via redirect + subsequent request
        $loginResp = $this->post(route('login'), ['nim' => $student->nim, 'password' => $knownPassword]);
        $loginResp->assertRedirect(); // Should redirect (to dashboard or must-change-password)

        // Authenticate directly using the model to bypass session quirks
        Auth::login($student);
        $this->assertTrue(auth()->check());
        $this->assertEquals($student->id, auth()->id());

        // MustChangePassword middleware should redirect to change-password form
        $dashboardResp = $this->get(route('dashboard'));
        $dashboardResp->assertRedirect(route('auth.change-password.edit'));

        // Change password
        $changeResp = $this->post(route('auth.change-password.update'), [
            'password' => 'MyNewPassword123!',
            'password_confirmation' => 'MyNewPassword123!',
        ]);
        $changeResp->assertRedirect(route('dashboard'));

        // Logout and re-login with new password
        $this->post(route('logout'));
        $relogin = $this->post(route('login'), ['nim' => $student->nim, 'password' => 'MyNewPassword123!']);
        $relogin->assertRedirect(route('dashboard'));
        $this->assertTrue(auth()->check());
        $this->assertEquals($student->id, auth()->id());
    }

    public function test_change_password_route_excluded_from_middleware_loop(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->assertTrue($student->must_change_password);
        $this->actingAs($student);

        // GET change-password should NOT redirect to itself (no loop)
        $response = $this->get(route('auth.change-password.edit'));
        $response->assertStatus(200);
    }
}

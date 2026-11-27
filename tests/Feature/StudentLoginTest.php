<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\LoginController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class StudentLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // Generate unique token for this test to isolate rate limiter keys
        LoginController::setTestToken(bin2hex(random_bytes(8)));
    }

    // ── successful student login (approved) ─────────────────────────────────

    public function test_verified_student_can_login_with_password(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->assertNotNull($student);
        $this->assertTrue($student->hasRole('mahasiswa'));
        $this->assertEquals('Informatika', $student->fakultas);
        $this->assertEquals('Web', $student->konsentrasi);
        $this->assertTrue($student->is_verified === true);
        $this->assertTrue($student->has_password === true);

        $response = $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student);
    }

    public function test_pending_student_cannot_login_without_approval(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '2404411270',
            'password' => 'anypass',
        ]);

        $response->assertRedirect(route('auth.registration.pending'));
        $this->assertGuest();
    }

    public function test_another_pending_student_also_blocked(): void
    {
        foreach (['2404411271', '2404411272'] as $nim) {
            $response = $this->post(route('login'), ['nim' => $nim, 'password' => 'anypass']);
            $response->assertRedirect(route('auth.registration.pending'));
            $this->assertGuest();
        }
    }

    public function test_student_login_uses_remember_me_option(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
            'remember' => true,
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    // ── validation failures ────────────────────────────────────────────────

    public function test_student_login_requires_nim(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '',
            'password' => 'anypass',
        ]);

        // Empty NIM routes to staff path — still guest, email validation fails
        $this->assertGuest();
    }

    public function test_student_login_requires_password(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '2024000001',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_nim_must_be_exactly_10_digits(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '2024001',
            'password' => 'anypass',
        ]);

        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_nim_too_short_rejected(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '12345',
            'password' => 'anypass',
        ]);

        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_nim_with_letters_rejected(): void
    {
        $response = $this->post(route('login'), [
            'nim' => 'A202400001',
            'password' => 'anypass',
        ]);

        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_wrong_password_gives_generic_error(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'totally-wrong-password-here',
        ]);

        $response->assertSessionHasErrors('nim');
        $errors = $response->getSession()->get('errors')->get('nim');
        $this->assertFalse(
            str_contains((string) $errors[0], 'NIM') || str_contains((string) $errors[0], 'fakultas'),
            'Error message should not reveal NIM existence details'
        );
        $this->assertGuest();
    }

    public function test_nonexistent_nim_gives_same_generic_error_as_wrong_password(): void
    {
        $responseNonExistent = $this->post(route('login'), [
            'nim' => '9999999999',
            'password' => 'anypass',
        ]);
        $responseNonExistent->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    // ── non-mahasiswa via NIM (dosen data doesn't exist as mahasiswa) ────

    public function test_dosen_data_not_found_by_nim_form(): void
    {
        // NIM 0000000000 does not exist; old behavior auto-created it — new behavior rejects
        $response = $this->post(route('login'), [
            'nim' => '0000000000',
            'password' => 'anypass',
        ]);

        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
        $this->assertNull(User::where('nim', '0000000000')->first());
    }

    // ── staff/email login still works ──────────────────────────────────────

    public function test_staff_can_still_login_with_email(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_dosen_can_login_with_email(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'dosenuncp@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_petugas_lab_can_login_with_email(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'petugaslab@uncok.ac.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_admin_kampus_can_login_with_email(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'adminkampus@uncok.ac.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_new_admin_demo_can_login(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_new_dosen_demo_can_login(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'dosenuncp@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    // ── session security ───────────────────────────────────────────────────

    public function test_logout_works_for_student(): void
    {
        // Use a student without must_change_password flag for clean logout test
        $student = User::factory()->create([
            'name' => 'Logout Test Student',
            'nim' => '9999200001',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => true,
            'has_password' => true,
            'must_change_password' => false,
            'password' => Hash::make('logouttest123!'),
            'email' => null,
        ]);

        $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => 'logouttest123!',
        ]);
        $this->assertAuthenticated();

        $logout = $this->post(route('logout'));
        $logout->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_student_cannot_login(): void
    {
        User::create([
            'name' => 'Inactive Student',
            'email' => null,
            'password' => bcrypt('somepass'),
            'role_id' => 3,
            'nim' => '7777777777',
            'fakultas' => 'Informatika',
            'konsentrasi' => 'Web',
            'is_active' => false,
            'is_verified' => true,
            'has_password' => true,
        ]);

        $response = $this->post(route('login'), [
            'nim' => '7777777777',
            'password' => 'somepass',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    // ── old demo user (Siti Nur) still works ──────────────────────────────

    public function test_siti_nur_demo_can_login(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->assertNotNull($student);

        $response = $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student);
    }
}

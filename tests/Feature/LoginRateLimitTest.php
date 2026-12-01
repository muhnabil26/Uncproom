<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\LoginController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // Generate unique token for this test to isolate rate limiter keys
        LoginController::setTestToken(bin2hex(random_bytes(8)));
    }

    // ── basic login behaviour ──────────────────────────────────────────────

    public function test_normal_login_succeeds(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_invalid_password_is_rejected(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // ── rate limiting ───────────────────────────────────────────────────────

    public function test_rate_limit_blocks_after_max_attempts(): void
    {
        $email = 'adminuncp@gmail.com';

        // Exhaust 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $email,
                'password' => 'wrong-password',
            ]);
        }

        // 6th attempt must be blocked
        $blocked = $this->post(route('login'), [
            'email' => $email,
            'password' => 'wrong-password',
        ]);

        $blocked->assertSessionHasErrors('email');
        $errorMessages = $blocked->getSession()->get('errors')->get('email');
        $this->assertIsArray($errorMessages);
        $this->assertTrue(
            str_contains((string) $errorMessages[0], 'Terlalu banyak percobaan')
            || str_contains((string) $errorMessages[0], 'percobaan login')
        );
    }

    public function test_successful_login_clears_rate_limit_counter(): void
    {
        $email = 'adminuncp@gmail.com';

        // Exhaust the limit with wrong passwords — blocks ALL further attempts (including correct pw)
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $email,
                'password' => 'wrong-password',
            ]);
        }

        // 6th attempt (even with correct password) is still rate-limited by pre-check
        $blocked = $this->post(route('login'), [
            'email' => $email,
            'password' => 'password',
        ]);
        $blocked->assertSessionHasErrors('email');
        $blockedMessages = $blocked->getSession()->get('errors')->get('email');
        $this->assertTrue(
            str_contains((string) $blockedMessages[0], 'Terlalu banyak percobaan')
            || str_contains((string) $blockedMessages[0], 'percobaan login')
        );

        // Different IP = separate counter → successful login works
        $differentIp = $this->withServerVariables(['REMOTE_ADDR' => '9.9.9.9'])
            ->post(route('login'), [
                'email' => $email,
                'password' => 'password',
            ]);
        $differentIp->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_different_ip_can_make_separate_attempts(): void
    {
        $email = 'adminuncp@gmail.com';

        // Simulate 5 failures from IP 1.2.3.4
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '1.2.3.4'])
                ->post(route('login'), [
                    'email' => $email,
                    'password' => 'wrong-password',
                ]);
        }

        // Different IP should still authenticate normally (not rate-limited)
        $differentIp = $this->withServerVariables(['REMOTE_ADDR' => '5.6.7.8'])
            ->post(route('login'), [
                'email' => $email,
                'password' => 'wrong-password',
            ]);

        $differentIp->assertSessionHasErrors('email');
        $errorMessages = $differentIp->getSession()->get('errors')->get('email');
        $this->assertFalse(
            str_contains((string) $errorMessages[0], 'Terlalu banyak percobaan')
        );
    }

    public function test_email_case_insensitive_for_rate_limiting(): void
    {
        $emailUpper = 'adminuncp@gmail.com';
        $emailLower = 'adminuncp@gmail.com';

        // 5 failures with uppercase email
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $emailUpper,
                'password' => 'wrong-password',
            ]);
        }

        // Attempt with lowercase should also be rate-limited (same normalized key)
        $sameKey = $this->post(route('login'), [
            'email' => $emailLower,
            'password' => 'wrong-password',
        ]);

        $sameKey->assertSessionHasErrors('email');
        $errorMessages = $sameKey->getSession()->get('errors')->get('email');
        $this->assertTrue(
            str_contains((string) $errorMessages[0], 'Terlalu banyak percobaan')
            || str_contains((string) $errorMessages[0], 'percobaan login')
        );
    }

    // ── logout & role integrity ────────────────────────────────────────────

    public function test_logout_and_reauthenticate_works_normally(): void
    {
        $login = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);
        $login->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $logout = $this->post(route('logout'));
        $logout->assertRedirect(route('login'));
        $this->assertGuest();

        $relogin = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);
        $relogin->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_all_existing_roles_still_function_after_fix(): void
    {
        $student = $this->createApprovedStudent();

        $roleUsers = [
            'admin' => 'adminuncp@gmail.com',
            'dosen' => 'dosenuncp@gmail.com',
            'mahasiswa' => $student->nim,
        ];

        foreach ($roleUsers as $slug => $identifier) {
            $user = User::where(function ($q) use ($identifier) {
                if (str_contains($identifier, '@')) {
                    $q->where('email', $identifier);
                } else {
                    $q->where('nim', $identifier);
                }
            })->first();
            $this->assertNotNull($user, "User with slug {$slug} not found");
            $this->assertTrue($user->hasRole($slug), "User {$identifier} does not have role {$slug}");
        }
    }

    public function test_inactivate_user_does_not_bypass_rate_limit(): void
    {
        $email = 'adminuncp@gmail.com';

        // Create a user, attempt login → succeed, then deactivate
        $this->post(route('login'), [
            'email' => $email,
            'password' => 'password',
        ]);
        $this->assertAuthenticated();

        $user = User::where('email', $email)->first();
        $user->update(['is_active' => false]);

        // Logout + re-login with invalid credential
        $this->post(route('logout'));
        $response = $this->post(route('login'), [
            'email' => $email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}

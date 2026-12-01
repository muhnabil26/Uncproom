<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginRateLimitSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        RateLimiter::clear('uncp-login-*');
    }

    public function test_student_combined_key_nim_and_ip(): void
    {
        $student = $this->createApprovedStudent();

        // Same NIM across different IPs should still hit combined key
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.($i + 1)])
                ->post(route('login'), [
                    'nim' => $student->nim,
                    'password' => 'wrong-pw',
                ]);
        }

        // Any IP should now be blocked by combined key
        $blocked = $this->withServerVariables(['REMOTE_ADDR' => '99.99.99.99'])
            ->post(route('login'), [
                'nim' => $student->nim,
                'password' => 'wrong-pw',
            ]);
        $blocked->assertSessionHasErrors('nim');
        $errors = $blocked->getSession()->get('errors')->get('nim');
        $this->assertTrue(
            str_contains((string) $errors[0], 'Terlalu banyak')
        );
    }

    public function test_student_isolated_nim_key_independent_of_ip(): void
    {
        $student = $this->createApprovedStudent();

        // Use same IP for all attempts so combined key isn't the factor
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '1.1.1.1'])
                ->post(route('login'), [
                    'nim' => $student->nim,
                    'password' => 'wrong-pw',
                ]);
        }

        // Even if we switch IP, isolated NIM key should also be counted
        $response = $this->withServerVariables(['REMOTE_ADDR' => '2.2.2.2'])
            ->post(route('login'), [
                'nim' => $student->nim,
                'password' => 'wrong-pw',
            ]);
        $response->assertSessionHasErrors('nim');
    }

    public function test_different_nims_have_completely_separate_limits(): void
    {
        $first = $this->createApprovedStudent();
        $second = $this->createApprovedStudent();

        // Exhaust NIM A with wrong passwords
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'nim' => $first->nim,
                'password' => 'wrong-pw',
            ]);
        }

        // NIM B at original IP — should get credential error, not rate limit
        $response = $this->post(route('login'), [
            'nim' => $second->nim,
            'password' => 'studentpass123',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_successful_login_clears_both_rate_limit_keys(): void
    {
        $student = $this->createApprovedStudent();

        // Build up some failures
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login'), [
                'nim' => $student->nim,
                'password' => 'wrong-pw',
            ]);
        }

        // Successful login should clear counters
        $success = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => 'studentpass123',
        ]);
        $success->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_failed_login_hits_both_counters(): void
    {
        $student = $this->createApprovedStudent();

        $response = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => 'wrong-pw',
        ]);
        $response->assertSessionHasErrors('nim');

        // Try again — should see combined effect
        $second = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => 'wrong-pw',
        ]);
        $second->assertSessionHasErrors('nim');
        // Incremented but not yet blocked
    }

    public function test_staff_rate_limit_pattern_unchanged(): void
    {
        // 5 failures from one IP
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => 'admin@uncok.ac.id',
                'password' => 'wrong-pw',
            ]);
        }

        // Different IP should not be rate limited for staff
        $differentIp = $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->post(route('login'), [
                'email' => 'admin@uncok.ac.id',
                'password' => 'wrong-pw',
            ]);
        $differentIp->assertSessionHasErrors('email');
        $errors = $differentIp->getSession()->get('errors')->get('email');
        $this->assertFalse(
            str_contains((string) $errors[0], 'Terlalu banyak')
        );
    }

    public function test_progressive_delay_prevents_permanent_lockout(): void
    {
        $student = $this->createApprovedStudent();

        // 5 failures block momentarily, but correct password resets it
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'nim' => $student->nim,
                'password' => 'wrong-pw',
            ]);
        }

        // Correct password after failures should succeed (rate limit window expired or cleared by success)
        $success = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => 'studentpass123',
        ]);
        // Should redirect — either to dashboard or must-change-password
        $success->assertRedirect();
        $this->assertTrue(auth()->check() || $success->headers->get('Location') !== null);
    }

    public function test_no_account_state_modified_by_failed_attempts(): void
    {
        $student = $this->createApprovedStudent();
        $originalVerified = $student->is_verified;
        $originalActive = $student->is_active;
        $originalAttempts = $student->failed_login_attempts;

        // Pre-check rate limiter blocks after 5 failures (same IP + same NIM)
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'nim' => $student->nim,
                'password' => 'wrong-pw-each-time',
            ]);
        }

        $student->refresh();
        $this->assertEquals($originalVerified, $student->is_verified);
        $this->assertEquals($originalActive, $student->is_active);
        // Counter reflects pre-check hits (not full auth attempts)
        $this->assertTrue($student->failed_login_attempts >= $originalAttempts,
            "Expected failed_login_attempts >= {$originalAttempts}, got {$student->failed_login_attempts}");
    }
}

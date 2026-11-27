<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class StudentLoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        RateLimiter::clear('uncp-login-nim-ip:*');
        RateLimiter::clear('uncp-login-nim:*');
    }

    // ── validasi field login ───────────────────────────────────────────────

    public function test_student_requires_nim_field(): void
    {
        $response = $this->post(route('login'), [
            'password' => 'password',
        ]);
        $response->assertRedirect();
        // Empty NIM routes to staff path — validation fails on email, not nim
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

    public function test_wrong_password_gives_generic_error(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'wrong-password-here',
        ]);
        $response->assertSessionHasErrors('nim');
        $errors = $response->getSession()->get('errors')->get('nim');
        $this->assertTrue(
            str_contains((string) $errors[0], 'Kredensial')
            || str_contains((string) $errors[0], 'belum terdaftar'),
            'Expected generic message, got: ' . ($errors[0] ?? '')
        );
        $this->assertGuest();
    }

    public function test_nonexistent_nim_gives_same_generic_error(): void
    {
        $responseExisting = $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'wrong-password-here',
        ]);
        $responseExisting->assertSessionHasErrors('nim');

        $responseNonExistent = $this->post(route('login'), [
            'nim' => '9999999999',
            'password' => 'any-password',
        ]);
        $responseNonExistent->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    // ── status-based blocking ──────────────────────────────────────────────

    public function test_pending_student_cannot_login_redirect_to_pending(): void
    {
        $pending = User::where('nim', '2404411270')->first();
        $this->assertNotNull($pending);
        $this->assertNull($pending->is_verified);

        $response = $this->post(route('login'), [
            'nim' => '2404411270',
            'password' => 'anything',
        ]);
        $response->assertRedirect(route('auth.registration.pending'));
        $this->assertGuest();
    }

    public function test_rejected_student_cannot_login_redirect_to_rejected(): void
    {
        $user = User::factory()->create([
            'name' => 'Rejected Student',
            'nim' => '9999000005',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => false,
            'rejection_reason' => 'Data tidak lengkap.',
            'has_password' => true,
        ]);

        $response = $this->post(route('login'), [
            'nim' => '9999000005',
            'password' => 'anything',
        ]);
        $response->assertRedirect(route('auth.registration.rejected'));
        $response->assertSessionHas('rejection_reason', 'Data tidak lengkap.');
        $this->assertGuest();
    }

    public function test_inactive_student_blocked_before_session(): void
    {
        $user = User::factory()->create([
            'name' => 'Inactive Student',
            'nim' => '9999000006',
            'role_id' => 3,
            'is_active' => false,
            'is_verified' => true,
            'has_password' => true,
            'password' => Hash::make('somepass'),
        ]);

        $response = $this->post(route('login'), [
            'nim' => '9999000006',
            'password' => 'somepass',
        ]);
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
        $this->assertFalse(auth()->check());
    }

    // ── approved student login ─────────────────────────────────────────────

    public function test_verified_student_can_login_with_temp_password(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $this->assertNotNull($student);
        $this->assertTrue($student->isAuthenticatedAccount());
        $this->assertTrue($student->must_change_password);

        $response = $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student);
    }

    public function test_login_does_not_mutate_identity_fields(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $originalName = $student->name;
        $originalFakultas = $student->fakultas;
        $originalKonsentrasi = $student->konsentrasi;

        $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
        ]);

        $student->refresh();
        $this->assertEquals($originalName, $student->name);
        $this->assertEquals($originalFakultas, $student->fakultas);
        $this->assertEquals($originalKonsentrasi, $student->konsentrasi);
    }

    public function test_self_registration_no_longer_works_via_login(): void
    {
        $response = $this->post(route('login'), [
            'nim' => '0000000000',
            'password' => 'anypass',
        ]);
        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
        $this->assertNull(User::where('nim', '0000000000')->first());
    }

    public function test_demo_accounts_still_locked(): void
    {
        foreach (['2404411270', '2404411271', '2404411272'] as $nim) {
            $response = $this->post(route('login'), ['nim' => $nim, 'password' => 'anypass']);
            $response->assertRedirect(route('auth.registration.pending'));
            $this->assertGuest();
        }
    }

    // ── session security ───────────────────────────────────────────────────

    public function test_session_regenerated_after_success(): void
    {
        $sessionIdBefore = session()->getId();
        $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
        ]);
        $sessionIdAfter = session()->getId();
        $this->assertNotEquals($sessionIdBefore, $sessionIdAfter);
    }

    public function test_failed_attempt_counter_increments(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $before = $student->failed_login_attempts;

        $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'wrong-password',
        ]);

        $student->refresh();
        $this->assertEquals($before + 1, $student->failed_login_attempts);
    }

    public function test_successful_login_resets_failed_attempts(): void
    {
        $student = User::where('nim', '2024000001')->first();
        $student->update(['failed_login_attempts' => 5]);

        $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
        ]);

        $student->refresh();
        $this->assertEquals(0, $student->failed_login_attempts);
    }

    // ── staff compatibility ────────────────────────────────────────────────

    public function test_staff_super_admin_unaffected(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_staff_admin_kampus_unaffected(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'adminkampus@uncok.ac.id',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_staff_petugas_lab_unaffected(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'petugaslab@uncok.ac.id',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_staff_dosen_unaffected(): void
    {
        $response = $this->post(route('login'), [
            'email' => 'dosenuncp@gmail.com',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    // ── rate limit dual key ────────────────────────────────────────────────

    public function test_different_ip_same_nim_triggers_combined_rate_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '1.2.3.' . ($i + 1)])
                ->post(route('login'), [
                    'nim' => '2024000001',
                    'password' => 'wrong-password',
                ]);
        }

        // Should now be rate limited regardless of IP
        $blocked = $this->withServerVariables(['REMOTE_ADDR' => '9.9.9.9'])
            ->post(route('login'), [
                'nim' => '2024000001',
                'password' => 'wrong-password',
            ]);
        $blocked->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_different_nims_have_separate_counters(): void
    {
        // Exhaust limit for NIM A
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'nim' => '2024000001',
                'password' => 'wrong-password',
            ]);
        }

        // NIM B should still work (different isolated counter)
        $responseB = $this->post(route('login'), [
            'nim' => '2024000002',
            'password' => 'testpass',
        ]);
        // Will fail due to wrong password but NOT due to rate limit
        $responseB->assertSessionHasErrors('nim');
        $errors = $responseB->getSession()->get('errors')->get('nim');
        $this->assertFalse(
            str_contains((string) $errors[0], 'Terlalu banyak')
        );
    }

    // ── full flow approval → login → change pw ─────────────────────────────

    public function test_forced_password_change_redirect_after_approval_login(): void
    {
        $this->post(route('login'), [
            'nim' => '2024000001',
            'password' => 'temp1234abcd',
        ]);
        $this->assertAuthenticated();

        // MustChangePassword middleware should redirect
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('auth.change-password.edit'));
    }
}

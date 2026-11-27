<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    // ── page renders ───────────────────────────────────────────────────────

    public function test_register_page_renders_for_guests(): void
    {
        $response = $this->get(route('auth.register'));
        $response->assertStatus(200);
        $response->assertViewIs('auth.register');
    }

    // ── required field validation ──────────────────────────────────────────

    public function test_register_requires_nama(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => '',
            'nim'                     => '9999000030',
            'fakultas'                => 'Matematika',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);
        $response->assertSessionHasErrors('nama');
    }

    public function test_register_requires_valid_10_digit_nim(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                  => 'Test User',
            'nim'                   => '12345',
            'fakultas'              => 'Matematika',
            'password'              => 'secretsecret',
            'password_confirmation' => 'secretsecret',
        ]);
        $response->assertSessionHasErrors('nim');
    }

    public function test_register_requires_fakultas(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Test User',
            'nim'                     => '9999000031',
            'fakultas'                => '',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);
        $response->assertSessionHasErrors('fakultas');
    }

    public function test_register_requires_password_min_6_chars(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Test User',
            'nim'                     => '9999000032',
            'fakultas'                => 'Matematika',
            'password'                => 'short',
            'password_confirmation'   => 'short',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_register_requires_password_confirmation_match(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Test User',
            'nim'                     => '9999000033',
            'fakultas'                => 'Matematika',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'notmatch',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_register_requires_program_studi_for_informatika(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Test User',
            'nim'                     => '9999000034',
            'fakultas'                => 'Informatika',
            'program_studi'           => '',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);
        $response->assertSessionHasErrors('program_studi');
    }

    public function test_register_allows_null_program_studi_for_other_faculties(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Matematika User',
            'nim'                     => '9999000035',
            'fakultas'                => 'Matematika',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);
        $response->assertRedirect(route('login'));
    }

    // ── duplicate NIM ───────────────────────────────────────────────────────

    public function test_duplicate_nim_rejected_at_registration(): void
    {
        $countBefore = User::where('nim', '2024000001')->count();

        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Duplicate Attempt',
            'nim'                     => '2024000001',
            'fakultas'                => 'Informatika',
            'program_studi'           => 'Web Development',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);
        $response->assertSessionHasErrors('nim');

        $countAfter = User::where('nim', '2024000001')->count();
        $this->assertEquals($countBefore, $countAfter);
    }

    public function test_duplicate_nim_shows_correct_error_message(): void
    {
        // First attempt fails silently (NIM already exists from seed)
        $this->post(route('auth.register.store'), [
            'nama'                    => 'Dupe Test',
            'nim'                     => '2024000001',
            'fakultas'                => 'Informatika',
            'program_studi'           => 'Web Development',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);

        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Dupe Test Again',
            'nim'                     => '2024000001',
            'fakultas'                => 'Informatika',
            'program_studi'           => 'Web Development',
            'password'                => 'differentpass1',
            'password_confirmation'   => 'differentpass1',
        ]);

        // Verify session has the expected error key (message content checked below)
        $response->assertSessionHasErrors('nim');
        /** @var \Illuminate\Support\MessageBag $bag */
        $bag = session('errors');
        $message = (string) ($bag ? $bag->first('nim') : '');
        $this->assertTrue(
            str_contains($message, 'NIM sudah terdaftar')
            || str_contains($message, 'silakan gunakan NIM lain'),
            'Expected NIM duplicate message, got: ' . $message
        );
    }

    // ── successful registration ─────────────────────────────────────────────

    public function test_successful_registration_creates_active_student(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'New Active Student',
            'nim'                     => '9999000036',
            'fakultas'                => 'Bahasa Indonesia',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);
        $response->assertRedirect(route('login'));

        $user = User::where('nim', '9999000036')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_verified === true);
        $this->assertTrue($user->has_password);
        $this->assertFalse($user->must_change_password);
        $this->assertTrue($user->is_active);
        $this->assertEquals(3, $user->role_id);
        // Non-Informatika fakultas has no program_studi requirement
        $this->assertNull($user->program_studi);
    }

    public function test_successful_registration_redirects_to_login_with_success(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Login Redirect Test',
            'nim'                     => '9999000037',
            'fakultas'                => 'Matematika',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');
    }

    public function test_registered_user_can_immediately_login(): void
    {
        $this->post(route('auth.register.store'), [
            'nama'                    => 'Instant Login',
            'nim'                     => '9999000038',
            'fakultas'                => 'Informatika',
            'program_studi'           => 'Rekayasa Perangkat Lunak',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);

        $response = $this->post(route('login'), [
            'nim'      => '9999000038',
            'password' => 'secretsecret',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_password_is_hashed_not_plaintext(): void
    {
        $this->post(route('auth.register.store'), [
            'nama'                    => 'Hash Test',
            'nim'                     => '9999000039',
            'fakultas'                => 'Matematika',
            'password'                => 'MySecureP@ssw0rd!',
            'password_confirmation'   => 'MySecureP@ssw0rd!',
        ]);

        $user = User::where('nim', '9999000039')->first();
        $this->assertNotNull($user, 'User should exist after registration');
        $this->assertNotEquals('MySecureP@ssw0rd!', $user->password);
        $this->assertTrue(Hash::check('MySecureP@ssw0rd!', $user->password));
    }

    public function test_registered_user_cannot_set_role_to_staff_or_admin(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Role Hijack Attempt',
            'nim'                     => '9999000040',
            'fakultas'                => 'Matematika',
            'role_id'                 => 1,
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);

        $user = User::where('nim', '9999000040')->first();
        $this->assertNotNull($user, 'User should be created even with role hijack attempt');
        $this->assertEquals(3, $user->role_id); // mahasiswa role always
    }

    // ── password strength ───────────────────────────────────────────────────

    public function test_password_below_6_chars_rejected(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Short PW',
            'nim'                     => '9999000041',
            'fakultas'                => 'Matematika',
            'password'                => 'short',
            'password_confirmation'   => 'short',
        ]);
        $response->assertSessionHasErrors('password');
    }

    public function test_password_exactly_6_chars_accepted(): void
    {
        $response = $this->post(route('auth.register.store'), [
            'nama'                    => 'Exact 6',
            'nim'                     => '9999000042',
            'fakultas'                => 'Matematika',
            'password'                => 'pass6!',
            'password_confirmation'   => 'pass6!',
        ]);
        $response->assertRedirect(route('login'));
    }

    // ── data preservation ───────────────────────────────────────────────────

    public function test_registration_preserves_all_provided_data(): void
    {
        $this->post(route('auth.register.store'), [
            'nama'                    => 'Data Preserved',
            'nim'                     => '9999000043',
            'fakultas'                => 'Informatika',
            'program_studi'           => 'Sistem Informasi Geografis',
            'phone'                   => '081234567890',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);

        $user = User::where('nim', '9999000043')->first();
        $this->assertEquals('Data Preserved', $user->name);
        $this->assertEquals('9999000043', $user->nim);
        $this->assertEquals('Informatika', $user->fakultas);
        $this->assertEquals('Sistem Informasi Geografis', $user->program_studi);
        $this->assertEquals('081234567890', $user->phone);
    }

    // ── concurrent NIM protection ───────────────────────────────────────────

    public function test_concurrent_registration_with_same_nim_only_one_succeeds(): void
    {
        // Register first request
        $this->post(route('auth.register.store'), [
            'nama'                    => 'First Reg',
            'nim'                     => '9999888877',
            'fakultas'                => 'Matematika',
            'password'                => 'secretsecret',
            'password_confirmation'   => 'secretsecret',
        ]);

        // Second request with same NIM should fail
        $second = $this->post(route('auth.register.store'), [
            'nama'                    => 'Second Reg',
            'nim'                     => '9999888877',
            'fakultas'                => 'Matematika',
            'password'                => 'differentpass1',
            'password_confirmation'   => 'differentpass1',
        ]);

        $second->assertSessionHasErrors('nim');

        $count = User::where('nim', '9999888877')->count();
        $this->assertEquals(1, $count);

        $user = User::where('nim', '9999888877')->first();
        $this->assertEquals('First Reg', $user->name);
    }
}

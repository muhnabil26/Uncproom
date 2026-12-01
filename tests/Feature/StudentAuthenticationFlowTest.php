<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\LoginController;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        LoginController::setTestToken(bin2hex(random_bytes(8)));
        // NIM master aktif untuk NIM dummy yang dipakai skenario registrasi di kelas ini.
        $this->activateMasterNimRange('9999000000', '9999000200');
    }

    // ── new student registration + immediate login ────────────────────────

    public function test_newly_registered_student_can_login_immediately(): void
    {
        $nim = '9999000100';
        $password = 'newstudent123';

        $response = $this->post(route('auth.register.store'), [
            'nama' => 'Mahasiswa Baru',
            'nim' => $nim,
            'fakultas' => 'Matematika',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('login'));

        $user = User::where('nim', $nim)->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_verified === true, 'New registration must have is_verified=true');
        $this->assertTrue($user->has_password === true, 'New registration must have has_password=true');
        $this->assertEquals(3, $user->role_id);

        // Can login immediately without admin approval
        $loginResponse = $this->post(route('login'), [
            'nim' => $nim,
            'password' => $password,
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_six_character_registration_password_can_login(): void
    {
        $nim = '9999000105';
        $password = 'pass6!';

        $this->post(route('auth.register.store'), [
            'nama' => 'Six Character Student',
            'nim' => $nim,
            'fakultas' => 'Matematika',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('login'));

        $student = User::where('nim', $nim)->firstOrFail();

        $this->post(route('login'), [
            'nim' => $nim,
            'password' => $password,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
    }

    public function test_registered_student_cannot_login_with_wrong_password(): void
    {
        $nim = '9999000101';
        $password = 'ownPassword123';

        $this->post(route('auth.register.store'), [
            'nama' => 'Wrong Password Student',
            'nim' => $nim,
            'fakultas' => 'Matematika',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('login'));

        $response = $this->post(route('login'), [
            'nim' => $nim,
            'password' => 'definitely-wrong',
        ]);

        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_registered_student_cannot_login_with_demo_password(): void
    {
        $nim = '9999000102';
        $password = 'ownPassword123';

        $this->post(route('auth.register.store'), [
            'nama' => 'Demo Password Student',
            'nim' => $nim,
            'fakultas' => 'Matematika',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('login'));

        $response = $this->post(route('login'), [
            'nim' => $nim,
            'password' => 'demo1234abcd',
        ]);

        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    public function test_two_registered_students_with_different_passwords_can_login_separately(): void
    {
        $firstNim = '9999000103';
        $firstPassword = 'firstStudent123';
        $secondNim = '9999000104';
        $secondPassword = 'secondStudent456';

        foreach ([
            [$firstNim, $firstPassword, 'First Student'],
            [$secondNim, $secondPassword, 'Second Student'],
        ] as [$nim, $password, $name]) {
            $this->post(route('auth.register.store'), [
                'nama' => $name,
                'nim' => $nim,
                'fakultas' => 'Matematika',
                'password' => $password,
                'password_confirmation' => $password,
            ])->assertRedirect(route('login'));
        }

        $first = User::where('nim', $firstNim)->firstOrFail();
        $second = User::where('nim', $secondNim)->firstOrFail();

        $this->post(route('login'), ['nim' => $firstNim, 'password' => $firstPassword])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($first);

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login'), ['nim' => $secondNim, 'password' => $secondPassword])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($second);
    }

    public function test_reseeding_does_not_overwrite_existing_account_password(): void
    {
        $user = User::where('email', 'adminuncp@gmail.com')->firstOrFail();
        $newPassword = 'changedPassword123';
        $user->update(['password' => Hash::make($newPassword)]);
        $passwordBefore = $user->fresh()->password;

        $this->seed(UserSeeder::class);

        $user->refresh();
        $this->assertSame($passwordBefore, $user->password);
        $this->assertTrue(Hash::check($newPassword, $user->password));
    }

    // ── wrong password gives credential error ────────────────────────────

    public function test_wrong_password_for_verified_student_gives_credential_error(): void
    {
        $student = $this->createApprovedStudent();

        $response = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => 'wrong-password-here',
        ]);

        $response->assertSessionHasErrors('nim');
        $this->assertGuest();
    }

    // ── pending student (non-demo, factory-created) follows pending flow ───

    public function test_pending_student_created_via_factory_redirects_to_approval_page(): void
    {
        $pendingStudent = User::factory()->pending()->create([
            'nim' => '9999000092',
            'role_id' => 3,
            'is_active' => true,
        ]);
        $this->assertTrue($pendingStudent->is_verified === null, 'Factory pending() must have is_verified=null');
        $this->assertFalse($pendingStudent->has_password, 'Factory pending() must have has_password=false');

        $response = $this->post(route('login'), [
            'nim' => '9999000092',
            'password' => 'demo1234abcd',
        ]);

        $response->assertRedirect(route('auth.registration.pending'));
        $response->assertSessionHas('status', 'pending_approval');
        $this->assertGuest();
    }

    // ── staff/auth still works normally ───────────────────────────────────

    public function test_admin_can_still_login_with_email_credentials(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin'));

        $response = $this->post(route('login'), [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_dosen_can_still_login_with_email_credentials(): void
    {
        $dosen = User::where('email', 'dosenuncp@gmail.com')->first();
        $this->assertNotNull($dosen);
        $this->assertTrue($dosen->hasRole('dosen'));

        $response = $this->post(route('login'), [
            'email' => 'dosenuncp@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($dosen);
    }

    // ── non-staff login via NIM never auto-creates account ────────────────

    public function test_nonexistent_nim_does_not_create_account_on_login_attempt(): void
    {
        $beforeCount = User::count();

        $this->post(route('login'), [
            'nim' => '9999999999',
            'password' => 'anypass',
        ]);

        $afterCount = User::count();
        $this->assertEquals($beforeCount, $afterCount, 'Login attempt must never create new accounts');
    }
}

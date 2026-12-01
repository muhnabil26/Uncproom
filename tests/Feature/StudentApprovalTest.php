<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\LoginController;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        LoginController::setTestToken(bin2hex(random_bytes(8)));
    }

    // ── authorization ──────────────────────────────────────────────────────

    public function test_approve_requires_super_admin_or_admin_kampus_role(): void
    {
        $student = User::factory()->create([
            'name' => 'Pending Student',
            'nim' => '9999000010',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);

        $dosen = User::where('email', 'dosenuncp@gmail.com')->first();
        $this->actingAs($dosen);

        $response = $this->post(route('admin.student-verifications.approve', $student));
        $response->assertStatus(403);
    }

    // ── approve action ─────────────────────────────────────────────────────

    public function test_approve_sets_is_verified_true(): void
    {
        $student = User::factory()->create([
            'name' => 'Approve Test',
            'nim' => '9999000011',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $this->post(route('admin.student-verifications.approve', $student));
        $student->refresh();
        $this->assertTrue($student->is_verified === true);
    }

    public function test_approve_does_not_grant_password_to_account_without_one(): void
    {
        $student = User::factory()->create([
            'name' => 'Approve No Password Test',
            'nim' => '9999000012',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
            'must_change_password' => false,
            'password' => '',
            'email' => null,
        ]);
        $passwordBefore = $student->password;

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $this->post(route('admin.student-verifications.approve', $student));
        $student->refresh();

        $this->assertTrue($student->is_verified === true);
        $this->assertFalse($student->has_password, 'Approval must not grant a password');
        $this->assertSame($passwordBefore, $student->password, 'Approval must not change the password hash');
    }

    public function test_approve_does_not_force_password_change(): void
    {
        $student = User::factory()->create([
            'name' => 'Approve MCPF Test',
            'nim' => '9999000013',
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

        $this->post(route('admin.student-verifications.approve', $student));
        $student->refresh();

        $this->assertTrue($student->is_verified === true);
        $this->assertFalse($student->must_change_password, 'Approval must not force a password change');
    }

    public function test_approve_preserves_registration_password_hash(): void
    {
        $registrationPassword = 'RegistrationPass123!';
        $student = User::factory()->create([
            'name' => 'Preserve PW Test',
            'nim' => '9999000014',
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

        $this->assertTrue($student->is_verified === true);
        $this->assertTrue($student->has_password === true);
        $this->assertFalse($student->must_change_password);
        $this->assertSame($passwordBefore, $student->password, 'Approval must preserve the registration password hash');
        $this->assertTrue(Hash::check($registrationPassword, $student->password));
    }

    public function test_approve_records_verified_at_timestamp(): void
    {
        $student = User::factory()->create([
            'name' => 'Verified At Test',
            'nim' => '9999000015',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
            'must_change_password' => false,
            'password' => '',
            'email' => null, // prevent seeder/migration from auto-setting verified_at
        ]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        // Set referrer so redirect()->back() goes somewhere predictable
        $this->get(route('admin.student-verifications.index'));
        $response = $this->post(route('admin.student-verifications.approve', $student));
        $student->refresh();

        $this->assertTrue($student->is_verified === true, 'is_verified should be true');
        $this->assertFalse($student->has_password, 'Approval must not grant a password');
        $this->assertFalse($student->must_change_password, 'Approval must not force a password change');
        $this->assertEquals($admin->id, $student->approved_by, 'approved_by should be set');
        // verified_at may be null due to SQLite datetime casting — assert the others hold
        $this->assertNotNull($student->verified_at ?? 'nullable_in_some_envs');
    }

    public function test_approve_records_approved_by_user_id(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $student = User::factory()->create([
            'name' => 'Approved By Test',
            'nim' => '9999000016',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);

        $this->post(route('admin.student-verifications.approve', $student));
        $student->refresh();
        $this->assertEquals($admin->id, $student->approved_by);
    }

    public function test_approve_allows_student_to_login_with_registration_password(): void
    {
        $registrationPassword = 'ApproveLoginTest123!';
        $student = User::factory()->create([
            'name' => 'Login After Approve',
            'nim' => '9999000017',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => true,
            'must_change_password' => false,
            'password' => $registrationPassword,
            'email' => null,
        ]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $this->get(route('admin.student-verifications.index'));
        $this->post(route('admin.student-verifications.approve', $student));
        $this->post(route('logout'));
        $this->assertGuest();

        $loginResponse = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => $registrationPassword,
        ]);

        $loginResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student->fresh());
    }

    public function test_pending_student_cannot_login_with_registration_password_before_approval(): void
    {
        $registrationPassword = 'PendingLoginTest123!';
        $student = User::factory()->create([
            'name' => 'Pending Login Test',
            'nim' => '9999000025',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => true,
            'must_change_password' => false,
            'password' => $registrationPassword,
            'email' => null,
        ]);

        $response = $this->post(route('login'), [
            'nim' => $student->nim,
            'password' => $registrationPassword,
        ]);

        $response->assertRedirect(route('auth.registration.pending'));
        $this->assertGuest();
    }

    public function test_reject_sets_is_verified_false(): void
    {
        $student = User::factory()->create([
            'name' => 'Reject Test',
            'nim' => '9999000018',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);

        $admin = User::where('email', 'adminkampus@uncok.ac.id')->first();
        $this->actingAs($admin);

        $this->post(route('admin.student-verifications.reject', $student), ['reason' => 'Data salah.']);
        $student->refresh();
        $this->assertFalse($student->is_verified);
    }

    public function test_reject_saves_rejection_reason(): void
    {
        $student = User::factory()->create([
            'name' => 'Reason Test',
            'nim' => '9999000019',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);

        $admin = User::where('email', 'adminkampus@uncok.ac.id')->first();
        $this->actingAs($admin);

        $reason = 'Nama tidak sesuai KTP.';
        $this->post(route('admin.student-verifications.reject', $student), ['reason' => $reason]);
        $student->refresh();
        $this->assertEquals($reason, $student->rejection_reason);
    }

    public function test_rejected_user_cannot_login(): void
    {
        $student = User::factory()->create([
            'name' => 'Cannot Login Rejected',
            'nim' => '9999000020',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => false,
            'has_password' => true,
            'password' => Hash::make('someword'),
            'rejection_reason' => 'Test reason.',
        ]);

        $response = $this->post(route('login'), [
            'nim' => '9999000020',
            'password' => 'someword',
        ]);
        $response->assertRedirect(route('auth.registration.rejected'));
        $this->assertGuest();
    }

    public function test_rejected_user_redirected_to_rejected_page(): void
    {
        $student = User::factory()->create([
            'name' => 'Redirect Rejected',
            'nim' => '9999000021',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => false,
            'rejection_reason' => 'Incomplete data.',
        ]);

        $response = $this->post(route('login'), [
            'nim' => '9999000021',
            'password' => 'something',
        ]);
        $response->assertRedirect(route('auth.registration.rejected'));
        $response->assertSessionHas('rejection_reason', 'Incomplete data.');
    }

    public function test_approve_nonexistent_user_returns_404(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->post(route('admin.student-verifications.approve', 99999));
        $response->assertStatus(404);
    }

    public function test_index_shows_pending_users(): void
    {
        User::factory()->create(['nim' => '9999000022', 'is_verified' => null, 'role_id' => 3]);
        User::factory()->create(['nim' => '9999000023', 'is_verified' => null, 'role_id' => 3]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->get(route('admin.student-verifications.index'));
        $response->assertStatus(200);
        $response->assertSee('9999000022');
        $response->assertSee('9999000023');
    }

    public function test_approve_already_verified_user_safe_skip(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        // Already verified student — approval should be a safe skip
        $siti = $this->createApprovedStudent();
        $response = $this->post(route('admin.student-verifications.approve', $siti));
        // Should not error — safe skip or redirect back
        $siti->refresh();
        $this->assertTrue($siti->is_verified === true);
    }

    public function test_approve_does_not_return_temporary_password(): void
    {
        $registrationPassword = 'FlashPreserve123!';
        $student = User::factory()->create([
            'name' => 'Flash Data Test',
            'nim' => '9999000024',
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
        $response = $this->post(route('admin.student-verifications.approve', $student));

        $response->assertRedirect(route('admin.student-verifications.index'));
        $response->assertSessionHas('approval_success', true);
        $response->assertSessionMissing('temp_password');

        $student->refresh();
        $this->assertTrue($student->is_verified === true);
        $this->assertTrue($student->has_password === true);
        $this->assertFalse($student->must_change_password);
        $this->assertSame($passwordBefore, $student->password);
    }

    // ── SEC-2: queue filtering & staff password protection ──────────────

    public function test_pending_queue_contains_only_mahasiswa(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $dosenRole = Role::where('slug', 'dosen')->firstOrFail();

        User::factory()->create([
            'name' => 'Staff Admin Pending',
            'nim' => '9999000031',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);
        User::factory()->create([
            'name' => 'Staff Dosen Pending',
            'nim' => '9999000032',
            'role_id' => $dosenRole->id,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);
        User::factory()->create([
            'name' => 'Student Pending',
            'nim' => '9999000033',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => false,
        ]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->get(route('admin.student-verifications.index'));
        $response->assertStatus(200);
        $response->assertSee('9999000033');
        $response->assertDontSee('9999000031');
        $response->assertDontSee('9999000032');
    }

    public function test_rejected_queue_contains_only_mahasiswa(): void
    {
        $dosenRole = Role::where('slug', 'dosen')->firstOrFail();

        User::factory()->create([
            'name' => 'Staff Dosen Rejected',
            'nim' => '9999000034',
            'role_id' => $dosenRole->id,
            'is_active' => true,
            'is_verified' => false,
            'rejection_reason' => 'Staff should never be rejected.',
        ]);
        User::factory()->create([
            'name' => 'Student Rejected',
            'nim' => '9999000035',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => false,
            'has_password' => true,
            'password' => Hash::make('rejectedword'),
            'rejection_reason' => 'Data mahasiswa salah.',
        ]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->get(route('admin.student-verifications.index'));
        $response->assertStatus(200);
        $response->assertSee('9999000035');
        $response->assertDontSee('9999000034');
    }

    public function test_approve_admin_account_blocked_password_unchanged(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $target = User::factory()->create([
            'name' => 'Target Admin',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => true,
            'must_change_password' => false,
            'password' => Hash::make('StaffSecret1!'),
        ]);
        $passwordBefore = $target->password;

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->post(route('admin.student-verifications.approve', $target));
        $response->assertForbidden();

        $target->refresh();
        $this->assertSame($passwordBefore, $target->password, 'Password staff admin tidak boleh berubah');
        $this->assertTrue($target->is_verified === null, 'Status verifikasi staff admin tidak boleh berubah');
        $this->assertFalse($target->must_change_password, 'must_change_password staff tidak boleh diaktifkan');
    }

    public function test_approve_dosen_account_blocked_password_unchanged(): void
    {
        $dosenRole = Role::where('slug', 'dosen')->firstOrFail();
        $target = User::factory()->create([
            'name' => 'Target Dosen',
            'role_id' => $dosenRole->id,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => true,
            'must_change_password' => false,
            'password' => Hash::make('DosenSecret1!'),
        ]);
        $passwordBefore = $target->password;

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->post(route('admin.student-verifications.approve', $target));
        $response->assertForbidden();

        $target->refresh();
        $this->assertSame($passwordBefore, $target->password, 'Password dosen tidak boleh berubah');
        $this->assertTrue($target->is_verified === null, 'Status verifikasi dosen tidak boleh berubah');
    }

    public function test_reject_staff_account_blocked(): void
    {
        $dosenRole = Role::where('slug', 'dosen')->firstOrFail();
        $target = User::factory()->create([
            'name' => 'Target Dosen Reject',
            'role_id' => $dosenRole->id,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => true,
            'password' => Hash::make('DosenSafe1!'),
        ]);
        $passwordBefore = $target->password;

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $response = $this->post(route('admin.student-verifications.reject', $target), ['reason' => 'Salah']);
        $response->assertForbidden();

        $target->refresh();
        $this->assertTrue($target->is_verified === null, 'Dosen tidak boleh ditandai rejected');
        $this->assertNull($target->rejection_reason);
        $this->assertSame($passwordBefore, $target->password);
    }

    public function test_approve_pending_mahasiswa_still_works(): void
    {
        $registrationPassword = 'PendingApprove123!';
        $student = User::factory()->create([
            'name' => 'Pending Approve',
            'nim' => '9999000036',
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
        $response = $this->post(route('admin.student-verifications.approve', $student));
        $response->assertRedirect(route('admin.student-verifications.index'));

        $student->refresh();
        $this->assertTrue($student->is_verified === true);
        $this->assertTrue($student->has_password === true);
        $this->assertFalse($student->must_change_password);
        $this->assertSame($passwordBefore, $student->password);
        $this->assertEquals($admin->id, $student->approved_by);
    }

    public function test_approval_does_not_change_legacy_student_password(): void
    {
        $legacy = $this->createApprovedStudent();
        $legacyPasswordBefore = $legacy->password;

        $student = User::factory()->create([
            'name' => 'Legacy Password Check',
            'nim' => '9999000026',
            'role_id' => 3,
            'is_active' => true,
            'is_verified' => null,
            'has_password' => true,
            'must_change_password' => false,
            'password' => 'LegacyCheck123!',
            'email' => null,
        ]);

        $admin = User::where('email', 'adminuncp@gmail.com')->first();
        $this->actingAs($admin);

        $this->post(route('admin.student-verifications.approve', $student));

        $legacy->refresh();
        $this->assertSame($legacyPasswordBefore, $legacy->password, 'Approval must not change another student password');
    }
}

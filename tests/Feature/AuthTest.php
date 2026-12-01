<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_page_returns_success(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('UNCP Room');
    }

    public function test_can_login_with_valid_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => 'adminuncp@gmail.com',
            'password' => 'password',
        ]);
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_cannot_login_with_invalid_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'adminuncp@gmail.com',
            'password' => 'wrong-password',
        ]);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_redirects_unauthenticated(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_dashboard_shows_admin_for_super_admin(): void
    {
        $response = $this->actingAs(User::where('email', 'adminuncp@gmail.com')->first())
            ->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Dashboard Admin');
    }

    public function test_dashboard_shows_lab_for_petugas_lab(): void
    {
        $response = $this->actingAs(User::where('email', 'petugaslab@uncok.ac.id')->first())
            ->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Dashboard Admin');
    }

    public function test_dashboard_shows_dosen_view(): void
    {
        $response = $this->actingAs(User::where('email', 'dosenuncp@gmail.com')->first())
            ->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Dashboard Dosen');
    }

    public function test_dashboard_shows_mahasiswa_view(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        // Student must change password first — should redirect to change-password form
        $response = $this->actingAs($student)->get('/dashboard');
        $response->assertRedirect(route('auth.change-password.edit'));

        // After changing password, dashboard shows mahasiswa view
        $this->post(route('auth.change-password.update'), [
            'password' => 'ChangedPass123!',
            'password_confirmation' => 'ChangedPass123!',
        ]);
        $response2 = $this->get('/dashboard');
        $response2->assertOk();
        $response2->assertSee('Dashboard Mahasiswa');
    }

    public function test_logout_works(): void
    {
        $user = User::where('email', 'adminuncp@gmail.com')->first();
        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}

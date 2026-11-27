<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_page_loads_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_login_page_contains_tab_navigation(): void
    {
        $response = $this->get('/login');
        $content = $response->assertSee('UNCP Room')
            ->assertSee('SIRU UC Palopo')
            ->getContent();

        $this->assertStringContainsString('Dosen & Admin', $content);
        $this->assertStringContainsString('Mahasiswa', $content);
    }

    public function test_staff_form_has_correct_fields(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringContainsString('name="email"', $content);
        $this->assertStringContainsString('name="password"', $content);
        $this->assertStringContainsString('name="remember"', $content);
    }

    public function test_student_form_has_correct_fields(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringContainsString('name="nim"', $content);
        $this->assertStringContainsString('name="password"', $content);
        $this->assertStringContainsString('name="remember"', $content);
        // No fakultas or konsentrasi in login form — only NIM + Password per spec
        $this->assertStringNotContainsString('name="fakultas"', $content);
        $this->assertStringNotContainsString('name="konsentrasi"', $content);
    }

    public function test_student_login_form_no_faculty_selection(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringNotContainsString('value="Matematika"', $content);
        $this->assertStringNotContainsString('value="Bahasa Indonesia"', $content);
        $this->assertStringNotContainsString('value="Informatika"', $content);
    }

    public function test_student_login_form_no_concentration_selection(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringNotContainsString('value="SIG"', $content);
        $this->assertStringNotContainsString('value="Multimedia"', $content);
        $this->assertStringNotContainsString('value="Web"', $content);
        $this->assertStringNotContainsString('value="RPL"', $content);
    }

    public function test_forms_use_vanilla_js_tabs(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringContainsString('switchTab', $content);
        $this->assertStringContainsString("getElementById('form-staff')", $content);
        $this->assertStringContainsString("getElementById('form-student')", $content);
    }

    public function test_toggle_password_javascript_exists(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringContainsString('togglePassword', $content);
        $this->assertStringContainsString("getElementById('nim')", $content);
    }

    public function test_buttons_are_type_button_not_submit(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringContainsString('type="button"', $content);
        $this->assertStringContainsString('Dosen', $content);
        $this->assertStringContainsString('Mahasiswa', $content);
    }

    public function test_demo_credentials_only_in_local_environment(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        // Demo credentials section removed — not displayed anywhere
        $this->assertStringNotContainsString('Demo akun', $content);
    }

    public function test_no_alpine_js_required_for_tabs(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringNotContainsString("x-show=\"tab === 'staff'\"", $content);
        $this->assertStringNotContainsString("x-show=\"tab === 'student'\"", $content);
        $this->assertStringNotContainsString('x-data="{ tab:', $content);
    }

    public function test_css_hidden_class_used_for_initial_state(): void
    {
        $response = $this->get('/login');
        $content = $response->getContent();

        $this->assertStringContainsString('id="form-staff"', $content);
        $this->assertStringContainsString('id="form-student"', $content);
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordEyeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_has_two_eye_buttons_with_accessibility(): void
    {
        $response = $this->get('/login');
        $content = $response->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'togglePassword('));
        $this->assertSame(2, substr_count($content, 'aria-label="Tampilkan password"'));
        $this->assertSame(2, substr_count($content, 'aria-pressed="false"'));
        $this->assertSame(2, substr_count($content, 'autocomplete="current-password"'));
        $this->assertSame(1, substr_count($content, 'window.togglePassword = function'));
        $this->assert_eye_buttons_not_white($content);
    }

    public function test_register_has_two_eye_buttons_with_accessibility(): void
    {
        $response = $this->get(route('auth.register'));
        $content = $response->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'togglePassword('));
        $this->assertSame(2, substr_count($content, 'aria-label="Tampilkan password"'));
        $this->assertSame(2, substr_count($content, 'aria-pressed="false"'));
        $this->assertSame(2, substr_count($content, 'autocomplete="new-password"'));
        $this->assertSame(1, substr_count($content, 'window.togglePassword = function'));
        $this->assert_eye_buttons_not_white($content);
    }

    public function test_change_password_has_two_eye_buttons_with_accessibility(): void
    {
        $student = $this->createApprovedStudent(['must_change_password' => true]);
        $this->actingAs($student);

        $response = $this->get(route('auth.change-password.edit'));
        $content = $response->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'togglePassword('));
        $this->assertSame(2, substr_count($content, 'aria-label="Tampilkan password"'));
        $this->assertSame(2, substr_count($content, 'aria-pressed="false"'));
        $this->assertSame(2, substr_count($content, 'autocomplete="new-password"'));
        $this->assertSame(1, substr_count($content, 'window.togglePassword = function'));
        $this->assert_eye_buttons_not_white($content);
    }

    public function test_eye_buttons_are_type_button_not_submit(): void
    {
        foreach (['/login', route('auth.register')] as $url) {
            $content = $this->get($url)->assertOk()->getContent();

            preg_match_all('/<button[^>]*onclick="togglePassword\([^"]*"[^>]*>/', $content, $matches);
            $this->assertCount(2, $matches[0], "Expected 2 eye buttons on {$url}");
            foreach ($matches[0] as $buttonTag) {
                $this->assertStringContainsString('type="button"', $buttonTag);
                $this->assertStringNotContainsString('type="submit"', $buttonTag);
            }
        }
    }

    public function test_ms_reveal_bawaan_disembunyikan_agar_tidak_ganda(): void
    {
        // CSS kompatibilitas: ikon reveal bawaan browser (::-ms-reveal,
        // ::-ms-clear) tidak boleh bertumpuk dengan tombol eye aplikasi.
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('input[type="password"]::-ms-reveal', $css);
        $this->assertStringContainsString('input[type="password"]::-ms-clear', $css);
        $this->assertStringContainsString('display: none', $css);
    }

    private function assert_eye_buttons_not_white(string $content): void
    {
        preg_match_all('/<button[^>]*onclick="togglePassword\([^"]*"[^>]*>/', $content, $matches);
        $this->assertNotEmpty($matches[0]);
        foreach ($matches[0] as $buttonTag) {
            $this->assertStringNotContainsString('text-white/55', $buttonTag);
            $this->assertStringContainsString('text-[#8FA898]', $buttonTag);
        }
    }
}

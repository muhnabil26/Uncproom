<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SplashScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_splash_screen_present_on_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('id="uncp-splash"', false)
            ->assertSee('images/uncp-logo.png', false)
            ->assertSee('UNCP ROOM')
            ->assertSee('University Room Management System')
            ->assertSee('uncpSplashSeen', false);
    }

    public function test_splash_screen_present_on_welcome_page(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('id="uncp-splash"', false)
            ->assertSee('images/uncp-logo.png', false)
            ->assertSee('University Room Management System');
    }

    public function test_splash_overlay_rendered_only_once_per_page(): void
    {
        $login = $this->get('/login')->getContent();
        $welcome = $this->get('/')->getContent();

        $this->assertSame(1, substr_count($login, 'id="uncp-splash"'));
        $this->assertSame(1, substr_count($welcome, 'id="uncp-splash"'));
    }

    public function test_splash_overlay_rendered_before_login_content(): void
    {
        $content = $this->get('/login')->getContent();

        $splashPosition = strpos($content, 'id="uncp-splash"');
        $loginFormPosition = strpos($content, 'id="form-staff"');

        $this->assertNotFalse($splashPosition);
        $this->assertNotFalse($loginFormPosition);
        $this->assertLessThan($loginFormPosition, $splashPosition);
    }

    public function test_splash_uses_window_load_and_bounded_fallback(): void
    {
        $content = $this->get('/login')->getContent();

        $this->assertStringContainsString("addEventListener('load', handleLoad", $content);
        $this->assertStringContainsString('FALLBACK_MS = 8000', $content);
        $this->assertStringContainsString('MAX_BEFORE_LOAD = 90', $content);
        $this->assertStringContainsString('MIN_DISPLAY_MS = 2500', $content);
        $this->assertStringContainsString('GROW_MS = 2500', $content);
        $this->assertStringContainsString('HOLD_AFTER_LOAD_MS = 500', $content);
        $this->assertStringContainsString('FADE_MS = reducedMotion ? 0 : 600', $content);
    }

    public function test_splash_waits_for_minimum_display_before_completing(): void
    {
        $content = $this->get('/login')->getContent();

        $this->assertStringContainsString('function maybeComplete()', $content);
        $this->assertStringContainsString('loadReached && minDisplayReached', $content);
        $this->assertStringContainsString('minDisplayTimer = window.setTimeout', $content);
        $this->assertStringContainsString('}, MIN_DISPLAY_MS);', $content);

        $start = strpos($content, 'function handleLoad()');
        $end = strpos($content, 'function complete()', $start);

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $handleLoadBody = substr($content, $start, $end - $start);

        $this->assertStringContainsString('loadReached = true;', $handleLoadBody);
        $this->assertStringContainsString('maybeComplete();', $handleLoadBody);
        $this->assertStringNotContainsString('render(100)', $handleLoadBody);
    }

    public function test_splash_fallback_forces_completion_after_eight_seconds(): void
    {
        $content = $this->get('/login')->getContent();

        $start = strpos($content, 'fallbackTimer = window.setTimeout(function () {');
        $end = strpos($content, '}, FALLBACK_MS);', $start);

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $fallbackBody = substr($content, $start, $end - $start);

        $this->assertStringContainsString('loadReached = true;', $fallbackBody);
        $this->assertStringContainsString('minDisplayReached = true;', $fallbackBody);
        $this->assertStringContainsString('complete();', $fallbackBody);
    }

    public function test_splash_marks_session_storage_after_overlay_removed(): void
    {
        $content = $this->get('/login')->getContent();

        $start = strpos($content, 'function removeOverlay()');
        $end = strpos($content, 'function render(', $start);

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        $removeOverlayBody = substr($content, $start, $end - $start);

        $removePosition = strpos($removeOverlayBody, 'removeChild(overlay)');
        $markPosition = strpos($removeOverlayBody, 'markSeen()');

        $this->assertNotFalse($removePosition);
        $this->assertNotFalse($markPosition);
        $this->assertLessThan($markPosition, $removePosition);
        $this->assertStringContainsString("sessionStorage.setItem(SEEN_KEY, '1')", $content);
    }

    public function test_splash_respects_prefers_reduced_motion(): void
    {
        $content = $this->get('/login')->getContent();

        $this->assertStringContainsString('prefers-reduced-motion: reduce', $content);
    }

    public function test_splash_not_rendered_on_dashboard(): void
    {
        $admin = User::where('email', 'adminuncp@gmail.com')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $this->assertStringNotContainsString('id="uncp-splash"', $response->getContent());
    }
}

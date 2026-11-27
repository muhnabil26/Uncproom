<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_manifest_endpoint_returns_valid_json(): void
    {
        $response = $this->get(route('pwa.manifest'));
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json');

        $json = $response->json();
        $this->assertEquals('UNCP Room', $json['name']);
        $this->assertEquals('standalone', $json['display']);
        $this->assertEquals('#1d4ed8', $json['theme_color']);
        $this->assertArrayHasKey('icons', $json);
        $this->assertGreaterThanOrEqual(4, count($json['icons']));
    }

    public function test_service_worker_file_accessible(): void
    {
        $response = $this->get('/js/service-worker.js');
        $response->assertOk();
        $content = $response->getContent();
        // Service worker registers itself using self.addEventListener
        $this->assertStringContainsString('self.addEventListener', $content);
    }

    public function test_offline_page_exists(): void
    {
        $response = $this->get(route('offline'));
        $response->assertOk();
        $response->assertSee('Anda Sedang Offline');
    }

    public function test_pwa_install_endpoint_returns_info(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $response = $this->actingAs($user)->get(route('pwa.install'));
        $response->assertOk();
        $json = $response->json();
        $this->assertTrue($json['supportsPwa']);
        $this->assertStringContainsString('manifest.json', $json['manifestUrl']);
    }

    public function test_sensitive_routes_excluded_from_sw_cache(): void
    {
        $response = $this->get('/js/service-worker.js');
        $content = $response->getContent();

        // Service worker explicitly excludes sensitive routes from cache
        $this->assertStringContainsString('/dashboard', $content);
        $this->assertStringContainsString('/notifications', $content);
        // Should use fetch() for these routes, not cache
        $this->assertStringContainsString('fetch(request)', $content);
    }

    public function test_manifest_available_without_auth(): void
    {
        // Manifest should be accessible without authentication (public resource)
        $response = $this->get(route('pwa.manifest'));
        $response->assertOk();
    }

    public function test_manifest_endpoint_does_not_require_login(): void
    {
        $response = $this->get('/manifest.json');
        $response->assertOk();
        $this->assertFalse($response->headers->has('Location'));
    }
}

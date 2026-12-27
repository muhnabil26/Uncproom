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

    public function test_service_worker_allowed_header_permits_root_scope(): void
    {
        // Script di /js/ harus boleh didaftarkan dengan scope / — tanpa header
        // ini browser menolak registrasi (SecurityError max scope /js/).
        $response = $this->get('/js/service-worker.js');
        $response->assertOk();
        $response->assertHeader('Service-Worker-Allowed', '/');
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

    // ── HIGH-3: ikon fisik + cache valid + offline fallback ────────────
    public function test_manifest_icons_exist_on_disk(): void
    {
        $response = $this->get(route('pwa.manifest'));
        $response->assertOk();

        $icons = $response->json('icons');
        $this->assertNotEmpty($icons);

        foreach ($icons as $icon) {
            $path = parse_url($icon['src'], PHP_URL_PATH);
            $this->assertFileExists(public_path(ltrim($path, '/')), "Ikon manifest hilang: {$icon['src']}");
        }
    }

    public function test_manifest_icons_have_correct_dimensions(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi GD tidak tersedia.');
        }

        $expected = ['72x72', '96x96', '128x128', '144x144', '152x152', '192x192', '384x384', '512x512'];

        foreach ($expected as $size) {
            [$w, $h] = array_map('intval', explode('x', $size));
            $file = public_path("images/icons/icon-{$size}.png");
            $this->assertFileExists($file);

            $info = getimagesize($file);
            $this->assertNotFalse($info, "File bukan gambar valid: {$file}");
            $this->assertSame($w, $info[0], "Lebar ikon {$size} salah");
            $this->assertSame($h, $info[1], "Tinggi ikon {$size} salah");
        }
    }

    public function test_service_worker_precache_only_valid_assets(): void
    {
        $response = $this->get('/js/service-worker.js');
        $response->assertOk();
        $content = $response->getContent();

        // Aset Vite hashed tidak boleh di-precache (nama tidak stabil).
        $this->assertStringNotContainsString("'/js/app.js'", $content);
        $this->assertStringNotContainsString("'/css/app.css'", $content);
        $this->assertStringNotContainsString("cache.addAll(['/'])", $content);

        // Ikon yang di-cache harus ada fisiknya.
        preg_match_all("#'/images/icons/icon-[^']+'#", $content, $matches);
        $this->assertNotEmpty($matches[0]);
        foreach ($matches[0] as $quoted) {
            $path = trim($quoted, "'");
            $this->assertFileExists(public_path(ltrim($path, '/')), "Aset SW cache hilang: {$path}");
        }
    }

    public function test_service_worker_caches_offline_fallback(): void
    {
        $response = $this->get('/js/service-worker.js');
        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString("'/offline'", $content);
        $this->assertStringContainsString('OFFLINE_URL', $content);
    }

    public function test_offline_fallback_is_precached_and_servable(): void
    {
        // Halaman offline harus bisa dimuat (sumber untuk cache SW).
        $response = $this->get(route('offline'));
        $response->assertOk();
        $response->assertSee('Anda Sedang Offline');
    }
}

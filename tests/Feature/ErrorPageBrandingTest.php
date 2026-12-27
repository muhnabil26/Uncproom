<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPageBrandingTest extends TestCase
{
    public function test_not_found_page_uses_uncp_branding(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('UNCP Room — Halaman Tidak Ditemukan')
            ->assertSee('images/favicon-32x32.png', false)
            ->assertSee('Kembali ke Login');
    }

    public function test_expired_page_uses_uncp_branding(): void
    {
        $html = view('errors.419')->render();

        $this->assertStringContainsString('UNCP Room — Sesi Berakhir', $html);
        $this->assertStringContainsString('images/favicon-32x32.png', $html);
        $this->assertStringContainsString('Kembali ke Login', $html);
    }

    public function test_all_branded_error_pages_include_uncp_favicon(): void
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $code) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString('UNCP Room —', $html);
            $this->assertStringContainsString('images/favicon-32x32.png', $html);
        }
    }
}

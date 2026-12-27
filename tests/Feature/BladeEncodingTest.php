<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BladeEncodingTest extends TestCase
{
    public function test_blade_views_do_not_start_with_a_utf8_bom(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $this->assertStringStartsNotWith(
                "\xEF\xBB\xBF",
                $file->getContents(),
                "Blade view contains a UTF-8 BOM: {$file->getRelativePathname()}"
            );
        }
    }

    public function test_login_response_keeps_branding_assets_in_the_head(): void
    {
        $response = $this->get('/login');

        $response->assertOk();

        $html = $response->getContent();

        $this->assertStringStartsWith('<!DOCTYPE html>', $html);
        $this->assertMatchesRegularExpression('/<head>.*<title>UNCP Room — Masuk<\/title>.*<\/head>/s', $html);
        $this->assertMatchesRegularExpression('/<head>.*images\/favicon-32x32\.png.*<\/head>/s', $html);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PwaInstallController extends Controller
{
    /**
     * Return data required by the frontend to detect installability.
     */
    public function installInfo(Request $request)
    {
        return response()->json([
            'supportsPwa' => true,
            'manifestUrl' => route('pwa.manifest'),
        ]);
    }

    /**
     * Serve web app manifest JSON.
     */
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => 'UNCP Room',
            'short_name' => 'UNCP Room',
            'description' => 'Sistem Reservasi Ruangan Universitas Cokroaminoto Palopo.',
            'start_url' => route('login'),
            'display' => 'standalone',
            'background_color' => '#f3f4f6',
            'theme_color' => '#1d4ed8',
            'orientation' => 'any',
            'icons' => [
                [
                    'src' => asset('images/icons/icon-72x72.png'),
                    'sizes' => '72x72',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('images/icons/icon-96x96.png'),
                    'sizes' => '96x96',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('images/icons/icon-128x128.png'),
                    'sizes' => '128x128',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('images/icons/icon-144x144.png'),
                    'sizes' => '144x144',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('images/icons/icon-152x152.png'),
                    'sizes' => '152x152',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('images/icons/icon-192x192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('images/icons/icon-384x384.png'),
                    'sizes' => '384x384',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => asset('images/icons/icon-512x512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }
}

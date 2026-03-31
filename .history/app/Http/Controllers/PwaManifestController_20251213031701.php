<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use Illuminate\Http\Request;

class PwaManifestController extends Controller
{
    public function show(Request $request, Merchant $merchant)
    {
        $slug = $merchant->slug;
        $name = $merchant->name ?? 'Student App';

        // Fallback icon (taruh file-nya di public/pwa/)
        // Kalau merchant punya kolom logo/icon sendiri, isi manual di sini.
        $icon192 = '/pwa/icon-192.png';
        $icon512 = '/pwa/icon-512.png';

        // Optional: jika kamu punya field di merchants table (misal: logo_url / icon_url)
        // uncomment dan sesuaikan nama kolomnya:
        // $icon192 = $merchant->icon_192_url ?? $merchant->logo_url ?? $icon192;
        // $icon512 = $merchant->icon_512_url ?? $merchant->logo_url ?? $icon512;

        $manifest = [
            'name' => $name,
            'short_name' => $name,
            'start_url' => "/{$slug}/app",
            'scope' => "/{$slug}/",
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#111827',
            'icons' => [
                [
                    'src' => $icon192,
                    'sizes' => '192x192',
                    'type' => 'image/png',
                ],
                [
                    'src' => $icon512,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                ],
            ],
        ];

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'no-cache, private',
        ]);
    }
}

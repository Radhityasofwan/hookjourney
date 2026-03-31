<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\Request;

class MerchantManifestController extends Controller
{
    public function show(Request $request, Merchant $merchant)
    {
        $slug = $merchant->slug;

        $manifest = [
            "name" => $merchant->name ?? "Student App",
            "short_name" => $merchant->name ?? "Student",
            "start_url" => "/{$slug}/app",
            "scope" => "/{$slug}/",
            "display" => "standalone",
            "background_color" => "#ffffff",
            "theme_color" => "#111827",
            "icons" => [
                [
                    "src" => "/pwa/icon-192.png",
                    "sizes" => "192x192",
                    "type" => "image/png",
                ],
                [
                    "src" => "/pwa/icon-512.png",
                    "sizes" => "512x512",
                    "type" => "image/png",
                ],
            ],
        ];

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}

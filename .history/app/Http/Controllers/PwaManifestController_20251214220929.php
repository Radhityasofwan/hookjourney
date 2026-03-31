<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PwaManifestController extends Controller
{
    public function show(Request $request, Merchant $merchant)
    {
        // Ambil data branding relation
        $branding = $merchant->branding;

        // Cek apakah merchant punya akses fitur Custom Branding
        // (Sesuai config/features.php: 'pwa_branding')
        $hasCustomBranding = $merchant->featureEnabled('pwa_branding');

        // Default Values (Fallback)
        $name  = $merchant->name;
        $short = substr($merchant->name, 0, 12);
        $theme = '#111827'; // Default dark/primary color
        $bg    = '#ffffff';
        $ver   = 1;
        $icons = [];

        // Jika punya akses branding & data branding ada, override defaults
        if ($hasCustomBranding && $branding) {
            $name  = $branding->app_name ?: $name;
            $short = $branding->app_short_name ?: $short;
            $theme = $branding->theme_color ?: $theme;
            $bg    = $branding->background_color ?: $bg;
            $ver   = (int) ($branding->updated_version ?? 1);

            // Proses Icon Custom
            $icons = $this->getCustomIcons($branding, $ver);
        }

        // Jika tidak ada icon custom (atau fitur mati), pakai default system icon
        // Pastikan file public/images/default-icon-192.png ada, atau kosongkan array
        if (empty($icons)) {
            $icons = [
                [
                    'src' => '/images/default-icon-192.png', // Pastikan file ini ada di folder public
                    'sizes' => '192x192',
                    'type' => 'image/png',
                ],
                [
                    'src' => '/images/default-icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                ]
            ];
        }

        $manifest = [
            'name' => $name,
            'short_name' => $short,
            'start_url' => "/{$merchant->slug}/app?v={$ver}",
            'scope' => "/{$merchant->slug}/",
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => $bg,
            'theme_color' => $theme,
            'icons' => $icons,
        ];

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'public, max-age=3600', // Cache 1 jam
        ]);
    }

    protected function getCustomIcons($branding, $ver): array
    {
        $icons = [];
        
        // PWA Icon 192
        if (!empty($branding->pwa_icon_192_path)) {
            $icons[] = [
                'src' => Storage::url($branding->pwa_icon_192_path) . "?v={$ver}",
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ];
        }

        // PWA Icon 512
        if (!empty($branding->pwa_icon_512_path)) {
            $icons[] = [
                'src' => Storage::url($branding->pwa_icon_512_path) . "?v={$ver}",
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ];
        }

        return $icons;
    }
}
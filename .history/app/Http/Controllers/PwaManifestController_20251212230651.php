<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PwaManifestController extends Controller
{
    public function show(Merchant $merchant): Response
    {
        $branding = $merchant->branding()->first();

        $appName = $branding?->app_name ?? $merchant->name;
        $short = $branding?->app_short_name ?? $merchant->name;
        $theme = $branding?->theme_color ?? '#111827';
        $bg = $branding?->background_color ?? '#ffffff';
        $v = $branding?->updated_version ?? 1;

        $icon192 = $branding?->pwa_icon_192_path ? Storage::url($branding->pwa_icon_192_path) : null;
        $icon512 = $branding?->pwa_icon_512_path ? Storage::url($branding->pwa_icon_512_path) : null;

        $icons = [];
        if ($icon192) $icons[] = ['src' => $icon192 . "?v={$v}", 'sizes' => '192x192', 'type' => 'image/png'];
        if ($icon512) $icons[] = ['src' => $icon512 . "?v={$v}", 'sizes' => '512x512', 'type' => 'image/png'];

        $data = [
            'name' => $appName,
            'short_name' => $short,
            'start_url' => "/{$merchant->slug}/app",
            'scope' => "/{$merchant->slug}/",
            'display' => 'standalone',
            'background_color' => $bg,
            'theme_color' => $theme,
            'icons' => $icons,
        ];

        return response(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
            ->header('Content-Type', 'application/manifest+json');
    }
}

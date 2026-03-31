<?php

namespace App\Http\Controllers;

use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PwaManifestController extends Controller
{
    public function show(Request $request, Merchant $merchant)
    {
        $branding = $merchant->branding;
        $hasCustomBranding = $merchant->featureEnabled('pwa_branding');

        // Default fallback
        $name  = $merchant->name ?? 'Student App';
        $short = Str::limit($name, 12, ''); // PWA short_name idealnya pendek tanpa ellipsis
        $theme = '#111827';
        $bg    = '#ffffff';
        $ver   = 1;

        // Untuk cache-busting + header caching lebih aman
        if ($hasCustomBranding && $branding) {
            $name  = $branding->app_name ?: $name;
            $short = $branding->app_short_name ?: $short;

            // Pastikan benar-benar pendek (beberapa launcher motong agresif)
            $short = Str::limit($short, 12, '');

            $theme = $branding->theme_color ?: $theme;
            $bg    = $branding->background_color ?: $bg;

            $ver = (int) ($branding->updated_version ?? 1);
            if ($ver < 1) $ver = 1;
        }

        // Icons: custom jika ada, fallback default
        $icons = ($hasCustomBranding && $branding)
            ? $this->getCustomIcons($branding, $ver)
            : [];

        if (empty($icons)) {
            // Pastikan file ini ada di public/images/
            $icons = $this->getDefaultIcons($ver);
        }

        // Start URL: pakai versi untuk busting cache launcher, tapi tetap dalam scope merchant
        $startUrl = "/{$merchant->slug}/app?v={$ver}";
        $scope    = "/{$merchant->slug}/";

        $manifest = [
            'id' => $scope, // id unik per merchant (berguna untuk instalasi terpisah)
            'name' => $name,
            'short_name' => $short,
            'lang' => 'id',
            'dir' => 'ltr',

            'start_url' => $startUrl,
            'scope' => $scope,

            // Standalone app feel
            'display' => 'standalone',
            // Beberapa browser mendukung override, aman untuk ditambahkan
            'display_override' => ['standalone', 'minimal-ui'],

            'orientation' => 'portrait',

            'background_color' => $bg,
            'theme_color' => $theme,

            'icons' => $icons,

            // Optional (bagus untuk “app-like”)
            'categories' => ['education', 'productivity'],
            'prefer_related_applications' => false,

            // Shortcuts (biar terasa app beneran di launcher)
            'shortcuts' => $this->buildShortcuts($merchant, $ver),

            // Bisa kamu isi nanti kalau punya file screenshot:
            // 'screenshots' => [...],
        ];

        // ETag sederhana agar cache lebih efisien
        $etag = sha1(json_encode([$merchant->id, $ver, $name, $short, $theme, $bg, $icons], JSON_UNESCAPED_SLASHES));

        // Jika client kirim If-None-Match dan sama, balikin 304
        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        return response()->json($manifest, 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => $etag,
        ]);
    }

    private function getDefaultIcons(int $ver): array
    {
        // purpose: any + maskable lebih aman untuk Android adaptive icon crop
        return [
            [
                'src' => "/images/default-icon-192.png?v={$ver}",
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => "/images/default-icon-192-maskable.png?v={$ver}",
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
            [
                'src' => "/images/default-icon-512.png?v={$ver}",
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => "/images/default-icon-512-maskable.png?v={$ver}",
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ];
    }

    protected function getCustomIcons($branding, int $ver): array
    {
        $icons = [];

        // Custom 192
        if (!empty($branding->pwa_icon_192_path)) {
            $url = Storage::url($branding->pwa_icon_192_path) . "?v={$ver}";
            $icons[] = [
                'src' => $url,
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            // Kalau kamu hanya punya 1 file untuk maskable, boleh pakai sama.
            $icons[] = [
                'src' => $url,
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ];
        }

        // Custom 512
        if (!empty($branding->pwa_icon_512_path)) {
            $url = Storage::url($branding->pwa_icon_512_path) . "?v={$ver}";
            $icons[] = [
                'src' => $url,
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any',
            ];
            $icons[] = [
                'src' => $url,
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ];
        }

        return $icons;
    }

    private function buildShortcuts(Merchant $merchant, int $ver): array
    {
        $slug = $merchant->slug;

        return [
            [
                'name' => 'Dashboard',
                'short_name' => 'Home',
                'url' => "/{$slug}/app?v={$ver}",
                'icons' => [
                    ['src' => "/images/shortcut-home.png?v={$ver}", 'sizes' => '96x96', 'type' => 'image/png'],
                ],
            ],
            [
                'name' => 'Chatbot',
                'short_name' => 'Chat',
                'url' => "/{$slug}/app/chatbot?v={$ver}",
                'icons' => [
                    ['src' => "/images/shortcut-chat.png?v={$ver}", 'sizes' => '96x96', 'type' => 'image/png'],
                ],
            ],
            [
                'name' => 'Profil',
                'short_name' => 'Profil',
                'url' => "/{$slug}/app/profile?v={$ver}",
                'icons' => [
                    ['src' => "/images/shortcut-profile.png?v={$ver}", 'sizes' => '96x96', 'type' => 'image/png'],
                ],
            ],
        ];
    }
}

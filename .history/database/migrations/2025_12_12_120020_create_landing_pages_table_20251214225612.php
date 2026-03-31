<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Merchant;
use App\Models\MerchantBranding;
use Illuminate\Http\Request;

class MerchantLandingController extends Controller
{
    /**
     * Public HOME page per merchant:
     * GET /{merchant}
     */
    public function __invoke(Merchant $merchant)
    {
        // 1. Ambil Branding
        $branding = MerchantBranding::query()
            ->where('merchant_id', $merchant->id)
            ->first();

        // 2. Cari Landing Page "Home" (slug 'home' atau '/')
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->whereIn('slug', ['home', '/', ''])
            ->first();

        // 3. Fallback: Jika tidak ada home, ambil halaman PUBLISHED pertama
        if (! $page) {
            $page = LandingPage::query()
                ->where('merchant_id', $merchant->id)
                ->where('status', 'published')
                ->orderBy('sort_order', 'asc')
                ->first();
        }

        // 4. Auto-Create Default Home jika benar-benar kosong
        if (! $page) {
            // Cek apakah ada halaman apapun (termasuk draft) untuk menghindari duplikat
            $exists = LandingPage::where('merchant_id', $merchant->id)->exists();
            
            if (! $exists) {
                $page = LandingPage::create([
                    'merchant_id' => $merchant->id,
                    'title' => $merchant->name,
                    'slug' => 'home',
                    'status' => 'published',
                    'settings' => [
                        'seo_title' => $merchant->name,
                        'seo_description' => 'Selamat datang di ' . $merchant->name,
                    ],
                ]);
            } else {
                abort(404, 'Halaman utama belum diatur oleh merchant.');
            }
        }

        return $this->renderPage($merchant, $branding, $page);
    }

    /**
     * Public CUSTOM page per merchant:
     * GET /{merchant}/{slug}
     */
    public function show(Merchant $merchant, string $slug)
    {
        // 1. Ambil Branding
        $branding = MerchantBranding::query()
            ->where('merchant_id', $merchant->id)
            ->first();

        // 2. Cari Landing Page sesuai slug
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return $this->renderPage($merchant, $branding, $page);
    }

    /**
     * Render view logic (DRY pattern)
     */
    protected function renderPage(Merchant $merchant, ?MerchantBranding $branding, LandingPage $page)
    {
        $blocks = $page->blocks()
            ->where('merchant_id', $merchant->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('public.merchant-landing', [
            'merchant' => $merchant,
            'branding' => $branding,
            'page' => $page,
            'blocks' => $blocks,
        ]);
    }
}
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
        $branding = MerchantBranding::query()->where('merchant_id', $merchant->id)->first();

        // 1. Prioritas: Cari halaman dengan slug 'home'
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->whereIn('slug', ['home', '/', ''])
            ->first();

        // 2. Fallback: Jika tidak ada home, ambil halaman PUBLISHED pertama (misal: /promo)
        if (! $page) {
            $page = LandingPage::query()
                ->where('merchant_id', $merchant->id)
                ->where('status', 'published')
                ->orderBy('sort_order', 'asc')
                ->first();
        }

        // 3. Auto-Create: Jika BENAR-BENAR kosong, buatkan Home default
        if (! $page) {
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
        }

        return $this->renderPage($merchant, $branding, $page);
    }

    /**
     * Public CUSTOM page per merchant:
     * GET /{merchant}/{slug}
     */
    public function show(Merchant $merchant, string $slug)
    {
        $branding = MerchantBranding::query()->where('merchant_id', $merchant->id)->first();

        // Cari halaman spesifik
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return $this->renderPage($merchant, $branding, $page);
    }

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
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
        // Jika tidak ada, buat default dengan slug 'home'
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->whereIn('slug', ['home', '/', ''])
            ->first();

        if (! $page) {
            $page = LandingPage::create([
                'merchant_id' => $merchant->id,
                'title' => $merchant->name,
                'slug' => 'home', // Default slug untuk homepage
                'status' => 'published',
                'settings' => [
                    'seo_title' => $merchant->name,
                    'seo_description' => 'Kelas online, rapi dan bertahap.',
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
        // 1. Ambil Branding
        $branding = MerchantBranding::query()
            ->where('merchant_id', $merchant->id)
            ->first();

        // 2. Cari Landing Page sesuai slug
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->where('slug', $slug)
            ->where('status', 'published') // Hanya tampilkan yang published
            ->firstOrFail();

        return $this->renderPage($merchant, $branding, $page);
    }

    /**
     * Render view logic (DRY pattern)
     */
    protected function renderPage(Merchant $merchant, ?MerchantBranding $branding, LandingPage $page)
    {
        // Ambil Blocks aktif & urutkan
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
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

        // 1. Prioritas: Cari halaman 'Home' yang statusnya PUBLISHED
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->whereIn('slug', ['home', '/', ''])
            ->where('status', 'published') // [FIX] Wajib Published
            ->first();

        // 2. Fallback: Jika Home tidak ada/draft, cari halaman PUBLISHED lain (misal: /promo)
        if (! $page) {
            $page = LandingPage::query()
                ->where('merchant_id', $merchant->id)
                ->where('status', 'published') // [FIX] Wajib Published
                ->orderBy('sort_order', 'asc')
                ->first();
        }

        // 3. Auto-Create: Hanya jika Merchant BELUM PUNYA halaman sama sekali (Database Kosong)
        if (! $page) {
            // Cek apakah ada halaman apapun (termasuk Draft)
            // Ini untuk mencegah error "Unique Constraint" saat mencoba auto-create 'home'
            // padahal 'home' versi draft sudah ada.
            $anyPageExists = LandingPage::where('merchant_id', $merchant->id)->exists();

            if (! $anyPageExists) {
                // Jika database kosong, buatkan Home default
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
                // Jika ada halaman tapi semuanya Draft -> Tampilkan 404 / Maintenance
                abort(404, 'Halaman utama sedang tidak tersedia (Maintenance).');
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
        $branding = MerchantBranding::query()->where('merchant_id', $merchant->id)->first();

        // Cari halaman spesifik, WAJIB Published
        $page = LandingPage::query()
            ->where('merchant_id', $merchant->id)
            ->where('slug', $slug)
            ->where('status', 'published') // [FIX] Security check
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
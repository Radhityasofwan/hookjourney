<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Merchant;
use App\Models\MerchantBranding;

class MerchantLandingController extends Controller
{
    /**
     * Public landing per merchant:
     * GET /{merchant}
     */
    public function __invoke(Merchant $merchant)
    {
        // Ambil branding TANPA relationship (stabil, tidak butuh $merchant->load('branding'))
        $branding = MerchantBranding::query()
            ->where('merchant_id', $merchant->id)
            ->first();

        // Landing page (buat otomatis jika belum ada)
        $page = LandingPage::query()->firstOrCreate(
            ['merchant_id' => $merchant->id],
            [
                'title' => $merchant->name,
                'status' => 'published',
                'settings' => [
                    'seo_title' => $merchant->name,
                    'seo_description' => 'Kelas online, rapi dan bertahap.',
                ],
            ]
        );

        // Blocks aktif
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

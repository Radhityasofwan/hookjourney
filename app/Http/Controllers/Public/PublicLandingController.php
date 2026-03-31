<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Merchant;
use Illuminate\Http\Request;

class PublicLandingController extends Controller
{
    public function show(Request $request, Merchant $merchant)
    {
        // kalau belum ada page atau masih draft, fallback ke login (sesuai kebutuhan)
        $page = LandingPage::where('merchant_id', $merchant->id)->first();

        if (!$page || ($page->status ?? 'published') !== 'published') {
            return redirect()->route('student.login', ['merchant' => $merchant->slug]);
        }

        $blocks = $page->blocks()
            ->where('merchant_id', $merchant->id)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($b) => (bool)($b->is_enabled ?? $b->is_active));

        return view('public.merchant-landing', [
            'merchant' => $merchant,
            'page' => $page,
            'blocks' => $blocks,
            'branding' => $merchant->branding ?? null,
        ]);
    }
}

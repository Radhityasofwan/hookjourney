<?php

namespace App\Http\Controllers;

use App\Models\LandingPage;
use App\Models\Merchant;
use Illuminate\Http\Request;

class PublicLandingController extends Controller
{
    public function show(Request $request, Merchant $merchant)
    {
        // Jika merchant belum punya landing atau masih draft, fallback ke login
        $page = LandingPage::where('merchant_id', $merchant->id)->first();

        if (! $page || $page->status !== 'published') {
            return redirect()->route('student.login', ['merchant' => $merchant->slug]);
        }

        $blocks = $page->blocks()
            ->where('is_enabled', true)
            ->get();

        $branding = $merchant->branding;

        return view('public.landing', compact('merchant', 'branding', 'page', 'blocks'));
    }
}

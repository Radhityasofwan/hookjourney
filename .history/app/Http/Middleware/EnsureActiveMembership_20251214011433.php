<?php

namespace App\Http\Middleware;

use App\Models\Membership;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

class EnsureActiveMembership
{
    public function handle(Request $request, Closure $next)
    {
        $merchant = $request->attributes->get('merchant')
            ?: $request->route('merchant')
            ?: $request->route('slug')
            ?: $request->route('merchantSlug');

        if (is_string($merchant) && $merchant !== '') {
            $merchant = Merchant::query()->where('slug', $merchant)->first();
        }

        if (!($merchant instanceof Merchant)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Merchant tidak ditemukan.'], 404);
            }
            return redirect()->to('/')->with('error', 'Merchant tidak ditemukan.');
        }

        // tenant context + share
        MerchantContext::set((int) $merchant->id);

        if ($request->route()) {
            $request->route()->setParameter('merchant', $merchant);
        }

        $request->attributes->set('merchant', $merchant);
        View::share('merchant', $merchant);

        // paksa guard student
        Auth::shouldUse('student');

        $user = Auth::guard('student')->user();
        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->to("/{$merchant->slug}/login");
        }

        // ambil membership aktif + eager load entitlements (biar view/logic stabil)
        $membership = Membership::query()
            ->with(['merchant', 'featureEntitlements'])
            ->where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$membership || !$membership->isActive()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Membership tidak aktif.'], 403);
            }
            return redirect()
                ->to("/{$merchant->slug}/login")
                ->with('error', 'Membership tidak aktif.');
        }

        // attach + share membership
        $request->attributes->set('membership', $membership);
        View::share('membership', $membership);

        return $next($request);
    }
}

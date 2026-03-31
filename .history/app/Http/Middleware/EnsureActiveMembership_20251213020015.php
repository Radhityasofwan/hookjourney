<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1) Resolve merchant dari attribute atau route param (merchant/slug/merchantSlug)
        $merchant = $request->attributes->get('merchant');

        if (! $merchant) {
            $merchant = $request->route('merchant')
                ?? $request->route('slug')
                ?? $request->route('merchantSlug');
        }

        // Kalau masih string slug, resolve ke model
        if (is_string($merchant) && $merchant !== '') {
            $merchant = Merchant::query()
                ->where('slug', $merchant)
                ->first();
        }

        // Kalau tidak valid, jangan 500
        if (! ($merchant instanceof Merchant)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Merchant tidak ditemukan.'], 404);
            }
            return redirect('/')->with('error', 'Merchant tidak ditemukan.');
        }

        // 2) Set tenant context + share merchant ke downstream
        MerchantContext::set((int) $merchant->id);

        if ($request->route()) {
            $request->route()->setParameter('merchant', $merchant);
        }

        $request->attributes->set('merchant', $merchant);
        View::share('merchant', $merchant);

        // 3) Hindari loop: jika sedang akses halaman login student, biarkan lewat
        // (middleware ini seharusnya dipasang hanya untuk /{merchant}/app/*, tapi ini safety-net)
        if ($request->is($merchant->slug . '/login') || $request->is($merchant->slug . '/login/*')) {
            return $next($request);
        }

        // 4) Ambil user: prioritas guard student, fallback ke default
        $user = null;

        if (Auth::guard('student')->check()) {
            $user = Auth::guard('student')->user();
        } elseif (Auth::check()) {
            $user = Auth::user();
        }

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->to("/{$merchant->slug}/login");
        }

        // 5) TODO membership check (sementara unblock)
        // GANTI sesuai sistem membership kamu:
        $active = true;

        if (! $active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Membership tidak aktif.'], 403);
            }
            return redirect()->to("/{$merchant->slug}/app")->with('error', 'Membership tidak aktif.');
        }

        return $next($request);
    }
}

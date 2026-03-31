<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use Closure;
use Illuminate\Http\Request;

class SetMerchantContext
{
    public function handle(Request $request, Closure $next)
    {
        // Route param bisa berupa:
        // - string slug (sebelum SubstituteBindings)
        // - Merchant model (setelah binding)
        $routeParam = $request->route('merchant') ?? $request->route('slug');

        $merchant = null;

        if ($routeParam instanceof Merchant) {
            $merchant = $routeParam;
        } elseif (is_string($routeParam) && $routeParam !== '') {
            // Cari by slug dulu (paling umum), fallback by id numeric
            $merchant = Merchant::query()
                ->where('slug', $routeParam)
                ->orWhere(function ($q) use ($routeParam) {
                    if (ctype_digit($routeParam)) {
                        $q->where('id', (int) $routeParam);
                    }
                })
                ->first();
        }

        // Simpan ke container biar gampang dipakai di mana-mana
        if ($merchant) {
            app()->instance('merchant', $merchant);
            // kalau kamu butuh global helper config/view share, taruh di sini.
            // view()->share('currentMerchant', $merchant);
        }

        return $next($request);
    }
}

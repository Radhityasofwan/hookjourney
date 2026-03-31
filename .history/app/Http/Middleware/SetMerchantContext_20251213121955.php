<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;

class SetMerchantContext
{
    public function handle(Request $request, Closure $next)
    {
        // IMPORTANT:
        // Filament panel path: /merchant/... TIDAK bawa slug param.
        // Jadi context harus dari session atau dari merchant milik user.

        $merchantId = 0;

        // 1) Ambil dari session (kalau ada switcher / pernah diset)
        if ($request->hasSession()) {
            $merchantId = (int) $request->session()->get('merchant_id', 0);
        }

        // 2) Fallback: ambil merchant pertama dari user yg login
        // Sesuaikan relasi user->merchantUsers() / pivot kamu.
        if ($merchantId <= 0 && auth()->check()) {
            $merchantId = (int) auth()->user()
                ->merchantUsers()               // <- pastikan relasi ini ada
                ->where('status', 'active')     // optional
                ->orderBy('id')
                ->value('merchant_id');

            if ($merchantId > 0 && $request->hasSession()) {
                $request->session()->put('merchant_id', $merchantId);
            }
        }

        // 3) Set ke MerchantContext + bind merchant object
        if ($merchantId > 0) {
            MerchantContext::set($merchantId);

            $merchant = Merchant::query()->find($merchantId);

            if ($merchant) {
                app()->instance('merchant', $merchant);
                view()->share('currentMerchant', $merchant);
            }
        } else {
            MerchantContext::clear();
            app()->forgetInstance('merchant');
        }

        return $next($request);
    }
}

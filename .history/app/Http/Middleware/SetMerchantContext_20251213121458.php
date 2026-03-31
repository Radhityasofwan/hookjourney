<?php

namespace App\Http\Middleware;

use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;

class SetMerchantContext
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check()) {
            // 1) prioritas dari session (kalau ada merchant switcher)
            $merchantId = (int) session('merchant_id', 0);

            // 2) fallback: ambil merchant pertama yang dimiliki user
            if ($merchantId <= 0) {
                // Sesuaikan relasi kamu: contoh pivot merchant_users
                $merchantId = (int) auth()->user()
                    ->merchantUsers()
                    ->value('merchant_id');
            }

            if ($merchantId > 0) {
                MerchantContext::set($merchantId); // set ke runtime + session
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SetMerchantContext
{
    public function handle(Request $request, Closure $next)
    {
        // default: bersihin dulu biar tidak “nyangkut” antar request
        MerchantContext::clear();

        $merchant = null;
        $merchantId = null;

        /**
         * 1) Prioritas: route param (untuk route yang punya merchant/slug)
         *    contoh: /{merchant:slug}/invite/{token}
         */
        $routeMerchant = $request->route('merchant') ?? $request->route('slug');

        if ($routeMerchant instanceof Merchant) {
            $merchant = $routeMerchant;
            $merchantId = (int) $merchant->id;
        } elseif (is_string($routeMerchant) && $routeMerchant !== '') {
            $merchant = Merchant::query()
                ->where('slug', $routeMerchant)
                ->when(ctype_digit($routeMerchant), fn ($q) => $q->orWhere('id', (int) $routeMerchant))
                ->first();

            $merchantId = $merchant ? (int) $merchant->id : null;
        }

        /**
         * 2) Optional: query param untuk set context manual (kalau kamu butuh multi-merchant)
         *    contoh: /merchant/member-invites?merchant_id=1
         */
        if (! $merchantId) {
            $qMerchantId = $request->query('merchant_id');
            if (is_string($qMerchantId) && ctype_digit($qMerchantId)) {
                $merchantId = (int) $qMerchantId;
            }
        }

        /**
         * 3) Session: merchant_id yang tersimpan
         */
        if (! $merchantId && $request->hasSession()) {
            $sessId = $request->session()->get('merchant_id');
            if (is_int($sessId) || (is_string($sessId) && ctype_digit($sessId))) {
                $merchantId = (int) $sessId;
            }
        }

        /**
         * 4) Fallback: ambil merchant pertama dari pivot merchant_users
         *    (TIDAK pakai relasi User::merchantUsers() biar tidak error)
         */
        if (! $merchantId && Auth::check()) {
            $merchantId = (int) (MerchantUser::query()
                ->where('user_id', Auth::id())
                // kalau tabel kamu punya kolom status, ini aman; kalau tidak ada, hapus baris ini
                ->when(\Schema::hasColumn((new MerchantUser)->getTable(), 'status'), fn ($q) => $q->where('status', 'active'))
                ->orderBy('id')
                ->value('merchant_id') ?? 0);

            if ($merchantId <= 0) {
                $merchantId = null;
            }
        }

        /**
         * 5) Load merchant model bila belum ada
         */
        if ($merchantId && ! $merchant) {
            $merchant = Merchant::find($merchantId);
        }

        /**
         * 6) Set context (INI YANG SEBELUMNYA BELUM KAMU SET)
         */
        if ($merchant) {
            app()->instance('merchant', $merchant);
            MerchantContext::set((int) $merchant->id);

            if ($request->hasSession()) {
                $request->session()->put('merchant_id', (int) $merchant->id);
            }
        }

        return $next($request);
    }
}

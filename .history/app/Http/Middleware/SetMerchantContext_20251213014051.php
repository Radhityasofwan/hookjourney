<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetMerchantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        /**
         * PRIORITAS 1: Tenant context dari URL slug (student / manifest / invite)
         * Route biasanya: /{merchant}/...
         *
         * Catatan penting:
         * - Jika route param 'merchant' masih string (slug), beberapa controller/view/middleware lain
         *   bisa error saat mengakses $merchant->name / $merchant->slug.
         * - Jadi kita resolve ke model dan sekaligus "replace" route param agar downstream selalu dapat Merchant model.
         */
        $merchantParam = $request->route('merchant');

        if (!empty($merchantParam)) {
            $merchant = $merchantParam instanceof Merchant
                ? $merchantParam
                : Merchant::query()->where('slug', (string) $merchantParam)->first();

            if ($merchant instanceof Merchant) {
                // Set tenant context
                MerchantContext::set((int) $merchant->id);

                // Replace route param supaya downstream (controller/view/middleware lain) menerima Merchant model, bukan string
                if ($request->route()) {
                    $request->route()->setParameter('merchant', $merchant);
                }

                // Share ke view untuk blade yang mengandalkan variabel $merchant
                View::share('merchant', $merchant);
            } else {
                // Jangan abort 404 di sini, supaya route non-tenant tidak ikut rusak.
                MerchantContext::clear();

                // Pastikan tidak ada "merchant" model yang ke-share dari request sebelumnya
                View::share('merchant', null);
            }

            return $next($request);
        }

        /**
         * PRIORITAS 2: Merchant panel (tanpa slug) => context dari user login (merchant_users)
         */
        if (auth()->check()) {
            $merchantId = MerchantUser::query()
                ->where('user_id', auth()->id())
                ->where('status', 'active')
                ->value('merchant_id');

            if ($merchantId) {
                MerchantContext::set((int) $merchantId);

                // Opsional: share merchant model jika kamu butuh di layout/panel view
                // (aman karena tidak mengubah route param apa pun)
                $merchant = Merchant::query()->find((int) $merchantId);
                View::share('merchant', $merchant);
            } else {
                MerchantContext::clear();
                View::share('merchant', null);
            }
        } else {
            // Route seperti /merchant/login: tidak ada tenant slug dan belum login
            MerchantContext::clear();
            View::share('merchant', null);
        }

        return $next($request);
    }
}

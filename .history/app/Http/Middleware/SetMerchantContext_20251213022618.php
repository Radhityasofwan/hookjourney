<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetMerchantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $merchantParam = $request->route('merchant');

        if (!empty($merchantParam)) {
            $merchant = $merchantParam instanceof Merchant
                ? $merchantParam
                : Merchant::query()->where('slug', (string) $merchantParam)->first();

            if ($merchant) {
                MerchantContext::set((int) $merchant->id);

                // pastikan downstream selalu dapat model
                if ($request->route()) {
                    $request->route()->setParameter('merchant', $merchant);
                }

                $request->attributes->set('merchant', $merchant);
                View::share('merchant', $merchant);
            } else {
                MerchantContext::clear();
            }
        } else {
            MerchantContext::clear();
        }

        return $next($request);
    }
}

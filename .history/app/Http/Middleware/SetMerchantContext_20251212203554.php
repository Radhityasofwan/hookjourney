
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
        // 1) Kalau route punya {merchant} (model binding), gunakan itu (student & landing).
        $routeMerchant = $request->route('merchant');
        if ($routeMerchant instanceof Merchant) {
            MerchantContext::set($routeMerchant->id);
            return $next($request);
        }

        // 2) Kalau tidak ada route merchant, dan ada user login (merchant panel), set merchant dari relasi.
        $user = $request->user();

        if ($user && ! $user->is_super_admin) {
            // owner_user_id adalah identitas tunggal merchant
            $merchant = Merchant::where('owner_user_id', $user->id)->first();

            // fallback: staff via pivot (kalau nanti dipakai)
            if (! $merchant) {
                $merchant = $user->merchants()->first();
            }

            if ($merchant) {
                MerchantContext::set($merchant->id);
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Support\MerchantContext;
use App\Support\PackageProvisioner;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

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
            $merchant   = $routeMerchant;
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
         * 4) Fallback: ambil merchant pertama dari pivot merchant_users (untuk user login)
         *    (TIDAK pakai relasi User::merchantUsers() biar tidak error)
         */
        if (! $merchantId && Auth::check()) {
            $merchantId = (int) (MerchantUser::query()
                ->where('user_id', Auth::id())
                ->when(
                    Schema::hasColumn((new MerchantUser)->getTable(), 'status'),
                    fn ($q) => $q->where('status', 'active')
                )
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
         * 5b) HARD SAFETY untuk Filament Merchant panel:
         *     kalau akses /merchant/* dan user login TAPI tidak terdaftar di merchant_users => jangan set context.
         *     (Biar tidak “nyolong” merchant lewat session/query)
         */
        $isMerchantPanel = $request->is('merchant') || $request->is('merchant/*');

        if ($isMerchantPanel && $merchant && Auth::check()) {
            $muQuery = MerchantUser::query()
                ->where('user_id', Auth::id())
                ->where('merchant_id', $merchant->id);

            if (Schema::hasColumn((new MerchantUser)->getTable(), 'status')) {
                $muQuery->where('status', 'active');
            }

            $allowed = $muQuery->exists();

            if (! $allowed) {
                MerchantContext::clear();

                if ($request->hasSession()) {
                    $request->session()->forget('merchant_id');
                }

                return $next($request);
            }
        }

        /**
         * 6) Set context (INI YANG PENTING)
         */
        if ($merchant) {
            app()->instance('merchant', $merchant);
            MerchantContext::set((int) $merchant->id);

            if ($request->hasSession()) {
                $request->session()->put('merchant_id', (int) $merchant->id);
            }

            /**
             * 7) Auto-provision default packages (Basic/Intermediate/Pro) per merchant (tanpa seeder).
             *    Dibikin sekali per session per merchant supaya ringan.
             */
            try {
                if (Schema::hasTable('packages') && Schema::hasColumn('packages', 'merchant_id')) {
                    $flagKey = 'merchant_packages_seeded_' . (int) $merchant->id;

                    if (! $request->hasSession() || ! $request->session()->get($flagKey, false)) {
                        PackageProvisioner::ensureDefaultsForMerchant($merchant);

                        if ($request->hasSession()) {
                            $request->session()->put($flagKey, true);
                        }
                    }
                }
            } catch (\Throwable $e) {
                // jangan bikin request gagal hanya karena provisioning
            }
        }

        return $next($request);
    }
}

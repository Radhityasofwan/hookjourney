<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use App\Support\MerchantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class EnsureActiveMembership
{
    public function handle(Request $request, Closure $next)
    {
        /**
         * Ambil merchant dari:
         * - request attribute (kalau ada)
         * - route param {merchant} / {slug} / {merchantSlug}
         */
        $merchant = $request->attributes->get('merchant');

        if (!$merchant) {
            $merchant = $request->route('merchant')
                ?? $request->route('slug')
                ?? $request->route('merchantSlug');
        }

        /**
         * Kalau masih string (slug), resolve ke model.
         */
        if (is_string($merchant) && $merchant !== '') {
            $merchant = Merchant::query()->where('slug', $merchant)->first();
        }

        /**
         * Kalau masih bukan Merchant model, jangan 500.
         */
        if (!($merchant instanceof Merchant)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Merchant tidak ditemukan.',
                ], 404);
            }

            return redirect()->to('/')->with('error', 'Merchant tidak ditemukan.');
        }

        /**
         * Konsistensi downstream:
         * - set tenant context
         * - set kembali param route jadi model
         * - share ke view
         * - set attributes supaya middleware/controller/view lain bisa pakai
         */
        MerchantContext::set((int) $merchant->id);

        if ($request->route()) {
            $request->route()->setParameter('merchant', $merchant);
        }

        $request->attributes->set('merchant', $merchant);
        View::share('merchant', $merchant);

        /**
         * Cek user (support guard student + default)
         */
        $user = $request->user('student') ?? $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->to("/{$merchant->slug}/login");
        }

        /**
         * TODO: GANTI sesuai sistem membership kamu.
         * sementara unblock dulu agar flow quiz jalan.
         */
        $active = true;

        if (!$active) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Membership tidak aktif.'], 403);
            }

            return redirect()->to("/{$merchant->slug}/app")->with('error', 'Membership tidak aktif.');
        }

        return $next($request);
    }
}

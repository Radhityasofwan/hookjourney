<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use Closure;
use Illuminate\Http\Request;

class EnsureActiveMembership
{
    public function handle(Request $request, Closure $next)
    {
        // 1) Ambil merchant dari atribut request (hasil SetMerchantContext), atau dari route param.
        $merchant = $request->attributes->get('merchant');

        if (!$merchant) {
            // beberapa app pakai param {merchant} / {slug}
            $merchant = $request->route('merchant')
                ?? $request->route('slug')
                ?? $request->route('merchantSlug');
        }

        // 2) Kalau masih string (slug), resolve ke model.
        if (is_string($merchant)) {
            $merchant = Merchant::query()->where('slug', $merchant)->first();
        }

        // 3) Kalau masih bukan model, jangan error fatal.
        if (!$merchant instanceof Merchant) {
            // biar tidak 500, arahkan ke login generic atau homepage
            // (sesuaikan kalau kamu punya route landing tertentu)
            return redirect()->to('/')->with('error', 'Merchant tidak ditemukan.');
        }

        // 4) Simpan balik biar downstream konsisten
        $request->attributes->set('merchant', $merchant);

        // 5) Bypass untuk route login/register (penting biar login page gak 500)
        // Sesuaikan pola path kalau berbeda
        $path = $request->path(); // contoh: kelas-kopi/login
        if (preg_match('~^' . preg_quote($merchant->slug, '~') . '/(login|register|password|forgot-password)~', $path)) {
            return $next($request);
        }

        // 6) Di sini baru cek membership (sesuaikan sesuai struktur tabel kamu)
        $user = $request->user();

        if (!$user) {
            return redirect()->to("/{$merchant->slug}/login");
        }

        // TODO: ganti logika ini sesuai sistem membership kamu
        // contoh pseudo:
        // $active = $user->memberships()->where('merchant_id', $merchant->id)->where('status','active')->exists();

        $active = true; // <-- sementara, supaya unblock dulu sampai flow quiz kelar

        if (!$active) {
            return redirect()->to("/{$merchant->slug}/app")->with('error', 'Membership tidak aktif.');
        }

        return $next($request);
    }
}

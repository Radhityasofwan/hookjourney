<?php

namespace App\Http\Middleware;

use App\Models\Membership;
use App\Models\MerchantUser;
use Closure;
use Illuminate\Http\Request;

class EnsureActiveMembership
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $merchant = $request->route('merchant');

        if (! $user) {
            return redirect("/{$merchant->slug}/login");
        }

        // Pastikan user memang student di merchant ini
        $pivot = MerchantUser::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->where('role', 'student')
            ->where('status', 'active')
            ->first();

        if (! $pivot) {
            abort(403, 'Akun tidak terdaftar sebagai member di kelas ini.');
        }

        // Membership harus spesifik merchant ini
        $m = Membership::where('merchant_id', $merchant->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $m || $m->status !== 'active') {
            abort(403, 'Akses member tidak aktif.');
        }

        if ($m->expires_at && now()->greaterThan($m->expires_at)) {
            $m->status = 'expired';
            $m->save();
            abort(403, 'Masa aktif member habis.');
        }

        return $next($request);
    }
}

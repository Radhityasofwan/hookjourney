<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMembership
{
    public function handle(Request $request, Closure $next): Response
    {
        // merchant bisa string slug atau model Merchant (tergantung middleware/binding)
        $merchantParam = $request->route('merchant');

        $merchant = $merchantParam instanceof Merchant
            ? $merchantParam
            : Merchant::where('slug', (string) $merchantParam)->first();

        if (!$merchant) {
            abort(404, 'Merchant not found');
        }

        // paksa konsisten: route param jadi Merchant model
        if (!($merchantParam instanceof Merchant) && $request->route()) {
            $request->route()->setParameter('merchant', $merchant);
        }

        // ==== LOGIC AUTH/MEMBERSHIP kamu yang existing ====
        // Minimal check: kalau session student tidak ada, redirect ke login merchant tsb
        $studentId = $request->session()->get('student_id'); // sesuaikan kalau key kamu beda

        if (!$studentId) {
            return redirect("/{$merchant->slug}/login");
        }

        // Jika kamu punya validasi membership khusus, taruh di sini (biar tetap aman)
        // contoh:
        // $ok = \App\Models\Membership::where('merchant_id',$merchant->id)
        //     ->where('student_id',$studentId)->where('status','active')->exists();
        // if (!$ok) return redirect("/{$merchant->slug}/login");

        return $next($request);
    }
}

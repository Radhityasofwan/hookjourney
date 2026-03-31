<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MemberInvite;
use App\Models\Merchant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequestInviteController extends Controller
{
    public function store(Request $request, Merchant $merchant): RedirectResponse
    {
        // Basic validation
        $data = $request->validate([
            'email' => ['required', 'email:rfc,dns', 'max:255'],
        ]);

        $email = strtolower(trim($data['email']));

        // Jika merchant nonaktif / tidak ditemukan -> model binding sudah handle.
        // OPTIONAL: kalau mau benar-benar invite-only, bisa cek config/feature flag di sini.

        $invite = MemberInvite::query()
            ->where('merchant_id', $merchant->id)
            ->where('email', $email)
            ->first();

        // Kalau sudah accepted -> jangan bikin pending lagi
        if ($invite && $invite->status === 'accepted') {
            return back()
                ->with('invite_requested', true)
                ->with('invite_requested_state', 'already_accepted');
        }

        // Kalau sudah issued -> jangan bikin pending lagi (anggap user tinggal cek email)
        if ($invite && $invite->status === 'issued') {
            return back()
                ->with('invite_requested', true)
                ->with('invite_requested_state', 'already_issued');
        }

        // Create / refresh pending request (TIDAK kirim email!)
        // NOTE: token boleh dibuat sekarang, tapi tidak akan valid sebelum approved (issued).
        $now = now();

        MemberInvite::updateOrCreate(
            [
                'merchant_id' => $merchant->id,
                'email' => $email,
            ],
            [
                'role' => 'student',
                'status' => 'pending_request',

                'token' => Str::random(48),

                'requested_at' => $now,
                'expires_at' => $now->copy()->addDays(7),

                // pastikan belum approved/used
                'approved_at' => null,
                'approved_by_user_id' => null,
                'accepted_at' => null,
                'used_at' => null,
            ]
        );

        return back()->with('invite_requested', true);
    }
}

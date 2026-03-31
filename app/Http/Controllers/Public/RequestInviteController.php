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
        $data = $request->validate([
            'email' => ['required', 'email:rfc,dns', 'max:255'],
        ]);

        $email = strtolower(trim($data['email']));
        $now = now();

        $invite = MemberInvite::query()
            ->where('merchant_id', $merchant->id)
            ->where('email', $email)
            ->first();

        // Kalau sudah issued/accepted, jangan bikin request baru
        if ($invite && in_array($invite->status, ['issued', 'accepted'], true)) {
            return redirect("/{$merchant->slug}")->with('invite_requested', true);
        }

        // 2-fase: request masuk pending_request (token wajib ada karena NOT NULL)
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

                'approved_at' => null,
                'approved_by_user_id' => null,
                'accepted_at' => null,
                'used_at' => null,
            ]
        );

        return redirect("/{$merchant->slug}")->with('invite_requested', true);
    }
}

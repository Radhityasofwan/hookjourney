<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MemberInvite;
use App\Models\Merchant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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

        // Kalau sudah accepted/issued, jangan downgrade jadi pending_request
        if ($invite && in_array($invite->status, ['issued', 'accepted'], true)) {
            return back()->with('invite_requested', true);
        }

        // Buat/refresh PENDING tanpa token & tanpa email
        MemberInvite::updateOrCreate(
            [
                'merchant_id' => $merchant->id,
                'email' => $email,
            ],
            [
                'role' => 'student',
                'status' => 'pending_request',

                // KUNCI: jangan buat token sebelum approve
                'token' => null,

                'requested_at' => $now,
                'expires_at' => $now->copy()->addDays(7),

                // reset approval/usage
                'approved_at' => null,
                'approved_by_user_id' => null,
                'accepted_at' => null,
                'used_at' => null,
            ]
        );

        return back()->with('invite_requested', true);
    }
}

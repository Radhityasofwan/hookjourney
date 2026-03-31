<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MemberInvite;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RequestInviteController extends Controller
{
    public function store(Request $request, Merchant $merchant)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($data['email']));

        /**
         * RULE:
         * - Submit dari landing => hanya request (pending_request)
         * - Merchant yang approve & send email (bukan admin)
         */
        $invite = MemberInvite::query()->firstOrNew([
            'merchant_id' => $merchant->id,
            'email'       => $email,
        ]);

        // Kalau sudah accepted, jangan overwrite jadi pending_request lagi.
        if ($invite->exists && $invite->status === 'accepted') {
            return back()->with('invite_requested', true);
        }

        $invite->forceFill([
            'merchant_id' => $merchant->id,
            'email'       => $email,
            'role'        => 'student',

            // >>> ini kunci: request dulu, bukan issued
            'status'      => 'pending_request',

            'requested_at' => now(),

            // token boleh ada (kolom biasanya NOT NULL), tapi link TIDAK dikirim sebelum approve.
            'token'        => $invite->token ?: Str::random(48),

            // expiry untuk request window (opsional). Saat approve, resource akan set expiry final.
            'expires_at'   => $invite->expires_at ?: now()->addDays(7),

            // kolom audit kalau nullable (aman)
            'created_by_user_id' => $invite->created_by_user_id ?? null,
            'approved_at'        => null,
            'approved_by_user_id'=> null,
            'used_at'            => null,
            'accepted_at'        => null,
        ]);

        $invite->save();

        return back()->with('invite_requested', true);
    }
}

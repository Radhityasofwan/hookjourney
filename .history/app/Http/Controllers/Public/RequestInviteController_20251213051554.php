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
            // ✅ jangan pakai dns, biar local.test / dev domain tetap lolos
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);

        $email = strtolower(trim($data['email']));

        $expiresAt = now()->addDays(7);

        $invite = MemberInvite::query()->updateOrCreate(
            [
                'merchant_id' => $merchant->id,
                'email'       => $email,
            ],
            [
                'token'        => Str::random(48),
                'status'       => 'pending_request',
                'requested_at' => now(),
                'expires_at'   => $expiresAt,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'merchant' => [
                    'id' => $merchant->id,
                    'slug' => $merchant->slug,
                ],
                'invite' => [
                    'id' => $invite->id,
                    'email' => $invite->email,
                    'status' => $invite->status,
                    'expires_at' => $invite->expires_at?->toISOString(),
                ],
            ], 200);
        }

        return back()->with('invite_requested', true);
    }
}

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
            'email' => ['required', 'email', 'max:190'],
        ]);

        $email = strtolower(trim($data['email']));

        $invite = MemberInvite::firstOrNew([
            'merchant_id' => $merchant->id,
            'email' => $email,
        ]);

        if (! $invite->exists) {
            $invite->token = Str::random(48);
        } elseif (empty($invite->token)) {
            $invite->token = Str::random(48);
        }

        // status flow
        $invite->status = $invite->status ?: 'pending_request';
        $invite->requested_at = now();

        $invite->save();

        if ($request->expectsJson() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'ok' => true,
                'merchant' => $merchant->slug,
                'email' => $invite->email,
                'status' => $invite->status,
            ]);
        }

        return back()->with('invite_requested', true);
    }
}

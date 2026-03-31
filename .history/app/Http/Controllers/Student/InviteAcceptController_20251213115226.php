<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MemberInvite;
use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class InviteAcceptController extends Controller
{
    public function show(Request $request, Merchant $merchant, string $token)
    {
        $invite = MemberInvite::where('merchant_id', $merchant->id)
            ->where('token', $token)
            ->firstOrFail();

        // status guard
        abort_if($invite->status === 'revoked', 410, 'Invite sudah dicabut.');
        abort_if($invite->status === 'pending_request', 403, 'Invite belum disetujui admin.');
        abort_if($invite->status !== 'issued', 410, 'Invite tidak valid.');

        // lifecycle guard
        abort_if($invite->accepted_at, 410, 'Invite sudah digunakan.');
        abort_if($invite->expires_at && now()->greaterThan($invite->expires_at), 410, 'Invite sudah kadaluarsa.');

        return view('student.invite-set-password', [
            'merchant' => $merchant,
            'token' => $token,
            'email' => $invite->email,
        ]);
    }

    public function submit(Request $request, Merchant $merchant, string $token)
    {
        $invite = MemberInvite::where('merchant_id', $merchant->id)
            ->where('token', $token)
            ->firstOrFail();

        // status guard
        abort_if($invite->status === 'revoked', 410, 'Invite sudah dicabut.');
        abort_if($invite->status === 'pending_request', 403, 'Invite belum disetujui admin.');
        abort_if($invite->status !== 'issued', 410, 'Invite tidak valid.');

        // lifecycle guard
        abort_if($invite->accepted_at, 410, 'Invite sudah digunakan.');
        abort_if($invite->expires_at && now()->greaterThan($invite->expires_at), 410, 'Invite sudah kadaluarsa.');

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $role = $invite->role ?: 'student';

        DB::transaction(function () use ($invite, $merchant, $data, $role) {
            // user
            $user = User::firstOrCreate(
                ['email' => $invite->email],
                ['name' => $invite->email, 'password' => Hash::make($data['password'])]
            );

            // selalu set password sesuai invite flow
            $user->password = Hash::make($data['password']);
            $user->email_verified_at = $user->email_verified_at ?? now();
            $user->save();

            // merchant user role mengikuti invite
            MerchantUser::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $user->id],
                ['role' => $role, 'status' => 'active']
            );

            // membership active (kalau ada kolom expires_at, silakan set sesuai kebutuhan)
            $membershipData = ['status' => 'active', 'started_at' => now()];
            if (Schema::hasColumn('memberships', 'expires_at')) {
                // contoh: kalau membership ada expiry, bisa di-set dari invite->expires_at atau null
                $membershipData['expires_at'] = null;
            }

            Membership::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $user->id],
                $membershipData
            );

            // mark invite accepted
            $invite->status = 'accepted';
            $invite->accepted_at = now();

            // kalau kolom used_at ada di tabel member_invites
            if (Schema::hasColumn('member_invites', 'used_at')) {
                $invite->used_at = now();
            }

            $invite->save();
        });

        // login student guard
        $user = User::where('email', $invite->email)->first();
        Auth::guard('student')->login($user, true);

        $request->session()->regenerate();

        return redirect("/{$merchant->slug}/app");
    }
}

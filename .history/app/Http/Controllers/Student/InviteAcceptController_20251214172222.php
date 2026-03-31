<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MemberInvite;
use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Models\Membership;
use App\Models\Package;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class InviteAcceptController extends Controller
{
    public function show(Request $request, Merchant $merchant, string $token)
    {
        $invite = MemberInvite::where('merchant_id', $merchant->id)
            ->where('token', $token)
            ->firstOrFail();

        if ($invite->status === 'pending_request') {
            return response()->view('student.invite-pending', [
                'merchant' => $merchant,
                'email' => $invite->email,
            ], 200);
        }

        abort_if($invite->status === 'revoked', 410, 'Invite sudah dibatalkan.');
        abort_if($invite->status === 'rejected', 410, 'Permintaan invite ditolak.');
        abort_if($invite->accepted_at, 410, 'Invite sudah digunakan.');
        abort_if($invite->expires_at && now()->greaterThan($invite->expires_at), 410, 'Invite sudah kadaluarsa.');
        abort_if($invite->status !== 'issued', 410, 'Invite tidak valid.');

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

        abort_if($invite->status === 'pending_request', 403, 'Menunggu approval merchant.');
        abort_if($invite->status === 'revoked', 410, 'Invite sudah dibatalkan.');
        abort_if($invite->status === 'rejected', 410, 'Permintaan invite ditolak.');
        abort_if($invite->accepted_at, 410, 'Invite sudah digunakan.');
        abort_if($invite->expires_at && now()->greaterThan($invite->expires_at), 410, 'Invite sudah kadaluarsa.');
        abort_if($invite->status !== 'issued', 410, 'Invite tidak valid.');

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::firstOrCreate(
            ['email' => strtolower(trim($invite->email))],
            ['name' => $invite->email, 'password' => Hash::make($data['password'])]
        );

        // selalu set password baru saat accept invite
        $user->password = Hash::make($data['password']);
        $user->email_verified_at = now();
        $user->save();

        // pastikan user jadi student di merchant ini
        MerchantUser::updateOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id],
            ['role' => 'student', 'status' => 'active']
        );

        // Validasi package harus milik merchant (kalau packages punya merchant_id)
        $package = null;
        if (! empty($invite->package_id)) {
            $q = Package::query()->whereKey($invite->package_id);

            if (Schema::hasColumn('packages', 'merchant_id')) {
                $q->where('merchant_id', $merchant->id);
            }

            if (Schema::hasColumn('packages', 'status')) {
                $q->where('status', 'active');
            }

            $package = $q->first();
        }

        /** @var Membership $membership */
        $membership = Membership::updateOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id],
            [
                'status' => 'active',
                'started_at' => now(),
                'expires_at' => null,
                'package_id' => $package?->id,
            ]
        );

        // ✅ seed entitlements dari package jika valid, else baseline merchant
        $membership->loadMissing(['merchant', 'package']);

        if ($package) {
            $membership->seedFeatureEntitlementsFromPackage($package, true);
        } else {
            $membership->seedFeatureEntitlementsFromMerchant(false);
        }

        $invite->accepted_at = now();
        $invite->status = 'accepted';
        $invite->save();

        // login (guard student kalau ada)
        $guard = config('auth.guards.student') ? 'student' : null;
        $guard ? Auth::guard($guard)->login($user, true) : Auth::login($user, true);

        $request->session()->regenerate();

        return redirect("/{$merchant->slug}/app");
    }
}

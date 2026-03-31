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
use Illuminate\Support\Facades\Hash;

class InviteAcceptController extends Controller
{
    public function show(Request $request, Merchant $merchant, string $token)
    {
        $invite = MemberInvite::where('merchant_id', $merchant->id)
            ->where('token', $token)
            ->firstOrFail();

        abort_if($invite->accepted_at, 410, 'Invite sudah digunakan.');
        abort_if(now()->greaterThan($invite->expires_at), 410, 'Invite sudah kadaluarsa.');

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

        abort_if($invite->accepted_at, 410, 'Invite sudah digunakan.');
        abort_if(now()->greaterThan($invite->expires_at), 410, 'Invite sudah kadaluarsa.');

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::firstOrCreate(
            ['email' => $invite->email],
            ['name' => $invite->email, 'password' => Hash::make($data['password'])]
        );

        $user->password = Hash::make($data['password']);
        $user->email_verified_at = now();
        $user->save();

        MerchantUser::firstOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id],
            ['role' => 'student', 'status' => 'active']
        );

        Membership::firstOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id],
            ['status' => 'active', 'started_at' => now()]
        );

        $invite->accepted_at = now();
        $invite->save();

        // ✅ login pakai guard student
        Auth::guard('student')->login($user);
        $request->session()->regenerate();

        return redirect("/{$merchant->slug}/app");
    }
}

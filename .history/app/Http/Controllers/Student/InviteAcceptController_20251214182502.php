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

        // Jika status masih pending request (belum di-approve merchant), arahkan ke view pending
        if ($invite->status === 'pending_request') {
            return response()->view('student.invite-pending', [
                'merchant' => $merchant,
                'email' => $invite->email,
            ], 200);
        }

        // Validasi Status Invite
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

        // Double Check Validasi Status (Security Layer)
        abort_if($invite->status === 'pending_request', 403, 'Menunggu approval merchant.');
        abort_if($invite->status === 'revoked', 410, 'Invite sudah dibatalkan.');
        abort_if($invite->status === 'rejected', 410, 'Permintaan invite ditolak.');
        abort_if($invite->accepted_at, 410, 'Invite sudah digunakan.');
        abort_if($invite->expires_at && now()->greaterThan($invite->expires_at), 410, 'Invite sudah kadaluarsa.');
        abort_if($invite->status !== 'issued', 410, 'Invite tidak valid.');

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // 1. Create atau Retrieve User
        $user = User::firstOrCreate(
            ['email' => strtolower(trim($invite->email))],
            ['name' => explode('@', $invite->email)[0], 'password' => Hash::make($data['password'])]
        );

        // Selalu update password & verifikasi email saat accept invite
        $user->password = Hash::make($data['password']);
        if (empty($user->email_verified_at)) {
            $user->email_verified_at = now();
        }
        $user->save();

        // 2. Assign Role Student di MerchantUser (Pivot Table)
        // Penting untuk otorisasi panel Filament (SetMerchantContext)
        if (class_exists(MerchantUser::class)) {
            MerchantUser::updateOrCreate(
                ['merchant_id' => $merchant->id, 'user_id' => $user->id],
                ['role' => 'student', 'status' => 'active']
            );
        }

        // 3. Validasi Package ID dari Invite
        $packageId = null;
        if (! empty($invite->package_id)) {
            $q = Package::query()->whereKey($invite->package_id);

            // Pastikan paket milik merchant ini (security check)
            if (Schema::hasColumn('packages', 'merchant_id')) {
                $q->where('merchant_id', $merchant->id);
            }
            // Pastikan paket masih aktif (opsional, tergantung kebijakan)
            if (Schema::hasColumn('packages', 'status')) {
                $q->where('status', 'active');
            }

            $packageId = $q->value('id');
        }

        // 4. Create Membership dengan Package
        /** @var Membership $membership */
        $membership = Membership::updateOrCreate(
            ['merchant_id' => $merchant->id, 'user_id' => $user->id],
            [
                'status' => 'active',
                'started_at' => now(),
                'expires_at' => null, // Atau hitung berdasarkan durasi paket jika ada
                'package_id' => $packageId, // [CRITICAL] Ini yang mengaktifkan fitur Plan
            ]
        );

        // NOTE: Kita TIDAK perlu seed/copy entitlements ke membership_feature_entitlements manual.
        // Logic 'Membership::hasFeature()' sudah otomatis mengecek Package Plan (Dynamic).
        
        // 5. Update Status Invite
        $invite->update([
            'status' => 'accepted',
            'accepted_at' => now(),
            'used_at' => now(),
        ]);

        // 6. Login User
        $guard = config('auth.guards.student') ? 'student' : 'web';
        Auth::guard($guard)->login($user, true);

        $request->session()->regenerate();

        return redirect()->route('student.app.home', $merchant->slug);
    }
}
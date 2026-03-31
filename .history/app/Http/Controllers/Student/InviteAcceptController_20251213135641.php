<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MemberInvite;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InviteAcceptController extends Controller
{
    public function show(Merchant $merchant, string $token)
    {
        $invite = MemberInvite::query()
            ->where('merchant_id', $merchant->id)
            ->where('token', $token)
            ->first();

        if (! $invite) {
            abort(404);
        }

        // Gate keras: pending_request tidak boleh dipakai
        if ($invite->status === 'pending_request') {
            return response()->view('student.invite-pending', [
                'merchant' => $merchant,
            ], 200);
        }

        if (in_array($invite->status, ['rejected', 'revoked'], true)) {
            return response()->view('student.invite-invalid', [
                'merchant' => $merchant,
                'reason' => 'Invite tidak tersedia.',
            ], 410);
        }

        if ($invite->expires_at && now()->greaterThan($invite->expires_at)) {
            return response()->view('student.invite-invalid', [
                'merchant' => $merchant,
                'reason' => 'Invite sudah kedaluwarsa.',
            ], 410);
        }

        if ($invite->status === 'accepted') {
            return response()->view('student.invite-invalid', [
                'merchant' => $merchant,
                'reason' => 'Invite sudah digunakan.',
            ], 410);
        }

        // status harus issued untuk bisa lanjut
        if ($invite->status !== 'issued') {
            return response()->view('student.invite-invalid', [
                'merchant' => $merchant,
                'reason' => 'Invite tidak valid.',
            ], 410);
        }

        // TODO: render view accept yang kamu sudah punya (form create account / confirm)
        return view('student.invite-accept', [
            'merchant' => $merchant,
            'invite' => $invite,
        ]);
    }

    public function submit(Request $request, Merchant $merchant, string $token)
    {
        // (Biarkan logic submit kamu yang sudah ada)
        // Pastikan di awal submit juga re-check status=issued + not expired seperti show()
        abort(501, 'Not implemented in this replacement. Keep your existing submit logic and add the same gating check as show().');
    }
}

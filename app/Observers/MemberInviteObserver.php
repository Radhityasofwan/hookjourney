<?php

namespace App\Observers;

use App\Mail\MemberInviteMail;
use App\Models\MemberInvite;
use Illuminate\Support\Facades\Mail;

class MemberInviteObserver
{
    public function created(MemberInvite $invite): void
    {
        /**
         * PENTING (2-fase):
         * - Landing page request membuat status=pending_request -> JANGAN kirim email.
         * - Email hanya boleh terkirim saat invite sudah "issued"
         *   (biasanya saat merchant manual create invite, atau klik Approve & Send).
         *
         * Note:
         * - Approve & Send saat ini sudah kirim email dari Filament action,
         *   jadi observer TIDAK menangani update.
         */
        if ($invite->status !== 'issued') {
            return;
        }

        // Safety: jangan kirim kalau token kosong
        if (empty($invite->token)) {
            return;
        }

        /**
         * Optional guard:
         * kalau kamu ingin auto-send HANYA untuk invite yang dibuat dari panel (merchant),
         * biasanya created_by_user_id terisi.
         * Kalau kolom ini tidak kamu punya / tidak dipakai, boleh hapus guard ini.
         */
        if (property_exists($invite, 'created_by_user_id') && empty($invite->created_by_user_id)) {
            return;
        }

        $slug = $invite->merchant()->value('slug');
        if (! $slug) {
            return;
        }

        $inviteUrl = url("/{$slug}/invite/{$invite->token}");

        Mail::to($invite->email)->send(new MemberInviteMail($invite, $inviteUrl));
    }
}


<?php

namespace App\Observers;

use App\Mail\MemberInviteMail;
use App\Models\MemberInvite;
use Illuminate\Support\Facades\Mail;

class MemberInviteObserver
{
    public function created(MemberInvite $invite): void
    {
        $slug = $invite->merchant()->value('slug');
        $inviteUrl = url("/{$slug}/invite/{$invite->token}");

        Mail::to($invite->email)->send(new MemberInviteMail($invite, $inviteUrl));
    }
}

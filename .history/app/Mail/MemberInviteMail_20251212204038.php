
<?php

namespace App\Mail;

use App\Models\MemberInvite;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MemberInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public MemberInvite $invite, public string $inviteUrl)
    {
    }

    public function build()
    {
        return $this->subject('Undangan Akses Kelas')
            ->view('emails.member-invite');
    }
}

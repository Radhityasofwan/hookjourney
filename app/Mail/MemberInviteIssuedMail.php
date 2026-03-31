<?php

namespace App\Mail;

use App\Models\MemberInvite;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MemberInviteIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public MemberInvite $invite) {}

    public function build()
    {
        $merchant = $this->invite->merchant;
        $link = url('/' . $merchant->slug . '/invite/' . $this->invite->token);

        return $this->subject("Undangan Akses - {$merchant->name}")
            ->view('emails.member-invite-issued')
            ->with([
                'merchant' => $merchant,
                'invite' => $this->invite,
                'link' => $link,
            ]);
    }
}

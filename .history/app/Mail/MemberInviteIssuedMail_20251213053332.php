<?php

namespace App\Mail;

use App\Models\MemberInvite;
use App\Models\Merchant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MemberInviteIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Merchant $merchant,
        public MemberInvite $invite,
        public string $inviteUrl
    ) {}

    public function build(): self
    {
        return $this
            ->subject("Undangan Akses: {$this->merchant->slug}")
            ->view('emails.member-invite-issued')
            ->with([
                'merchant'  => $this->merchant,
                'invite'    => $this->invite,
                'inviteUrl' => $this->inviteUrl,
            ]);
    }
}

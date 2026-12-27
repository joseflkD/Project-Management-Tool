<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  string  $inviter  their name */
    public function __construct(public string $inviter, public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->inviter} invited you to Tasklane");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.account-invitation',
            with: ['days' => User::INVITATION_DAYS],
        );
    }
}

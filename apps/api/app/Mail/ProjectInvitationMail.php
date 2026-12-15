<?php

namespace App\Mail;

use App\Models\ProjectInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProjectInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ProjectInvitation $invitation) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->inviterName()} invited you to {$this->invitation->project->name} on Tasklane",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.project-invitation',
            with: [
                'inviter' => $this->inviterName(),
                'project' => $this->invitation->project,
                'url' => $this->invitation->url(),
                'days' => ProjectInvitation::LIFETIME_DAYS,
            ],
        );
    }

    private function inviterName(): string
    {
        return $this->invitation->invitedBy?->name ?? 'Someone';
    }
}

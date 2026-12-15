<?php

namespace App\Support;

use App\Mail\ProjectInvitationMail;
use App\Models\ProjectInvitation;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends an invitation email and says whether it really went out. A mail
 * server that's down or not set up shouldn't lose the invitation: the
 * owner can still copy its link, so a failure is reported and returned
 * rather than thrown.
 */
class InvitationMailer
{
    public static function send(ProjectInvitation $invitation): bool
    {
        try {
            Mail::to($invitation->email)->send(new ProjectInvitationMail($invitation->loadMissing(['project', 'invitedBy'])));

            // The "log" mailer (the default until MAIL_MAILER is set) only
            // writes the email to the log, so nobody receives it
            return config('mail.default') !== 'log';
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}

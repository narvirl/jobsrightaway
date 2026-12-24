<?php

namespace App\Mail;

use App\Models\JobProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * "Confirm your email" before job alerts start. It shows nothing the person who filled in the form typed
 * (such as a name), so the form can't be used to send someone a message of your own.
 */
class ConfirmAlerts extends Mailable
{
    use Queueable, SerializesModels;

    private const LINK_VALID_DAYS = 7;

    public string $confirmUrl;

    public function __construct(public JobProfile $profile)
    {
        $this->confirmUrl = URL::temporarySignedRoute('alerts.confirm', now()->addDays(self::LINK_VALID_DAYS), $profile);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirm your email to start your job alerts');
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.confirm-alerts',
            text: 'mail.confirm-alerts-text',
            with: ['siteName' => config('app.name'), 'validDays' => self::LINK_VALID_DAYS],
        );
    }
}

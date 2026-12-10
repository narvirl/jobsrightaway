<?php

namespace App\Mail;

use App\Models\JobListing;
use App\Models\JobProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class JobAlert extends Mailable
{
    use Queueable, SerializesModels;

    public string $unsubscribeUrl;

    /**
     * @param  Collection<int, JobListing>  $jobs
     */
    public function __construct(public JobProfile $profile, public Collection $jobs)
    {
        $this->unsubscribeUrl = URL::signedRoute('alerts.unsubscribe', $profile);
    }

    public function envelope(): Envelope
    {
        $top = $this->jobs->first();
        $count = $this->jobs->count();

        return new Envelope(
            subject: $count === 1
                ? "New match: {$top->title} at {$top->company}"
                : "{$count} new jobs for you, incl. {$top->title} at {$top->company}",
        );
    }

    /**
     * One-click unsubscribe (RFC 8058), required by Gmail and Yahoo for bulk senders.
     */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.job-alert',
            text: 'mail.job-alert-text',
            with: [
                'siteName' => config('app.name'),
                'jobUrl' => fn (JobListing $job) => route('jobs.show', $job).'?'.http_build_query([
                    'utm_source' => 'job-alert',
                    'utm_medium' => 'email',
                    'utm_campaign' => $this->profile->alert_frequency,
                ]),
                'browseUrl' => route('jobs.index', array_filter([
                    'q' => Str::limit((string) $this->profile->current_title, 60, ''),
                ])),
            ],
        );
    }
}

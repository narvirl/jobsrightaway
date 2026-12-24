<?php

namespace App\Models;

use Database\Factories\JobProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'uuid', 'user_id', 'job_listing_id', 'full_name', 'email', 'phone', 'city', 'current_title', 'experience_years',
    'desired_job_type', 'work_mode_preference', 'skills', 'linkedin_url', 'summary', 'alert_frequency',
    'alerts_consent', 'pages_viewed', 'seconds_on_site', 'last_alerted_at', 'unsubscribed_at', 'alerts_sent',
])]
class JobProfile extends Model
{
    /** @use HasFactory<JobProfileFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'alerts_consent' => 'boolean',
            'email_confirmed_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'last_alerted_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Profiles that opted in to alerts at this frequency, confirmed their address and haven't unsubscribed.
     */
    #[Scope]
    protected function subscribedTo(Builder $query, string $frequency): void
    {
        $query->where('alert_frequency', $frequency)
            ->where('alerts_consent', true)
            ->whereNotNull('email_confirmed_at')
            ->whereNull('unsubscribed_at');
    }

    /**
     * Alerts were asked for, but nobody has shown yet that the address is theirs.
     */
    public function needsEmailConfirmation(): bool
    {
        return $this->alerts_consent && $this->alert_frequency !== 'never'
            && $this->email_confirmed_at === null && $this->unsubscribed_at === null;
    }

    public function firstName(): string
    {
        return Str::of($this->full_name)->trim()->before(' ')->toString();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether steps 1–2 are filled in, so a signed-in user can skip the form.
     */
    public function isComplete(): bool
    {
        return filled($this->full_name) && filled($this->email) && filled($this->city)
            && filled($this->current_title) && $this->experience_years !== null
            && filled($this->desired_job_type) && filled($this->work_mode_preference);
    }

    /**
     * Percentage of optional + required fields filled in, for the account dashboard.
     */
    public function completeness(): int
    {
        $fields = ['full_name', 'email', 'phone', 'city', 'current_title', 'experience_years', 'skills', 'desired_job_type', 'work_mode_preference', 'linkedin_url', 'summary'];

        return (int) round(collect($fields)->filter(fn (string $field) => filled($this->{$field}))->count() / count($fields) * 100);
    }

    /**
     * @return BelongsTo<JobListing, $this>
     */
    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }
}

<?php

namespace App\Services;

use App\Mail\ConfirmAlerts;
use App\Models\JobProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Asks people to confirm their address before job alerts start, so nobody can sign up someone else.
 *
 * Confirmations share the mail plan's daily limit with the alerts, so they have a daily maximum of their own.
 * One that doesn't fit is sent by `alerts:confirm`, which runs hourly.
 */
class AlertConfirmations
{
    private const MAX_PER_ADDRESS_A_DAY = 3;

    /** Requests that couldn't be sent within this many days are given up. */
    private const RETRY_DAYS = 3;

    /**
     * Send the confirmation email if this profile needs one and the limits allow it.
     */
    public function send(JobProfile $profile): bool
    {
        if (! $profile->needsEmailConfirmation() || $this->remainingToday() < 1 || ! $this->addressHasRoom($profile->email)) {
            return false;
        }

        try {
            Mail::to($profile->email)->send(new ConfirmAlerts($profile));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        $profile->forceFill(['confirmation_sent_at' => now()])->save();

        return true;
    }

    /**
     * Send the confirmations that didn't fit earlier, oldest first; returns how many were sent.
     */
    public function sendWaiting(int $limit): int
    {
        return JobProfile::query()
            ->where('alerts_consent', true)
            ->where('alert_frequency', '!=', 'never')
            ->whereNull('unsubscribed_at')
            ->whereNull('email_confirmed_at')
            ->whereNull('confirmation_sent_at')
            ->where('updated_at', '>', now()->subDays(self::RETRY_DAYS))
            ->oldest('id')
            ->limit($limit)
            ->get()
            ->filter(fn (JobProfile $profile) => $this->send($profile))
            ->count();
    }

    /**
     * Start the alerts: the visitor opened the link we sent to this address.
     */
    public function confirm(JobProfile $profile): void
    {
        $profile->forceFill(['email_confirmed_at' => $profile->email_confirmed_at ?? now(), 'unsubscribed_at' => null])->save();

        if ($profile->user && $profile->user->email === $profile->email && ! $profile->user->email_verified_at) {
            $profile->user->forceFill(['email_verified_at' => now()])->save();
        }
    }

    public function sentToday(): int
    {
        return $this->recent()->count();
    }

    private function remainingToday(): int
    {
        return config('jobscraper.confirmations_daily_max') - $this->sentToday();
    }

    /**
     * At most one email an hour and a few a day to one address, so the form can't be used to flood an inbox.
     */
    private function addressHasRoom(string $email): bool
    {
        $sent = $this->recent()->where('email', $email)->pluck('confirmation_sent_at');

        return $sent->count() < self::MAX_PER_ADDRESS_A_DAY && $sent->every(fn ($sentAt) => $sentAt->lt(now()->subHour()));
    }

    /**
     * @return Builder<JobProfile>
     */
    private function recent(): Builder
    {
        return JobProfile::query()->where('confirmation_sent_at', '>', now()->subDay());
    }
}

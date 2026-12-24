<?php

namespace App\Console\Commands;

use App\Mail\JobAlert;
use App\Models\JobProfile;
use App\Services\AlertConfirmations;
use App\Services\AlertMatcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('alerts:send
    {frequency : daily or weekly}
    {--limit=0 : Stop after this many emails (0 = only the daily cap applies)}
    {--dry-run : Show who would get what without sending}')]
#[Description('Email new matching jobs to subscribed profiles')]
class SendJobAlerts extends Command
{
    /**
     * Minimum gap between two alerts, so a re-run of the scheduler never double-sends.
     */
    private const MIN_GAP_HOURS = ['daily' => 20, 'weekly' => 144];

    /**
     * How far back to look the first time a profile is alerted.
     */
    private const LOOKBACK_DAYS = ['daily' => 1, 'weekly' => 7];

    /**
     * Stop the run after this many failures in a row: the mail server is refusing us, so the rest would fail too.
     */
    private const MAX_FAILURES_IN_A_ROW = 3;

    /**
     * How long to leave an address alone after a failed send, so bad addresses can't hold up everyone behind them.
     */
    private const RETRY_FAILED_AFTER_HOURS = 3;

    public function handle(AlertMatcher $matcher): int
    {
        $frequency = $this->argument('frequency');

        if (! array_key_exists($frequency, self::MIN_GAP_HOURS)) {
            $this->error('Frequency must be daily or weekly.');

            return self::INVALID;
        }

        if (! $this->option('dry-run') && app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
            $this->error('MAIL_MAILER is "'.config('mail.default').'", which never delivers email. No alerts sent.');

            return self::FAILURE;
        }

        $limit = $this->remainingToday();

        if ((int) $this->option('limit') > 0) {
            $limit = min($limit, (int) $this->option('limit'));
        }

        $failuresInARow = 0;
        $stats = ['sent' => 0, 'no_matches' => 0, 'failed' => 0];

        foreach ($this->dueProfiles($frequency)->cursor() as $profile) {
            if ($stats['sent'] >= $limit) {
                break;
            }

            if (Cache::has($this->failedKey($profile))) {
                continue;
            }

            $since = $profile->last_alerted_at ?? $profile->created_at->copy()->subDays(self::LOOKBACK_DAYS[$frequency]);
            $jobs = $matcher->matchesFor($profile, $since);

            if ($jobs->isEmpty()) {
                $stats['no_matches']++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("{$profile->email}: {$jobs->count()} jobs (top: {$jobs->first()->title})");
                $stats['sent']++;

                continue;
            }

            try {
                Mail::to($profile->email, $profile->full_name)->send(new JobAlert($profile, $jobs));
            } catch (Throwable $e) {
                report($e);
                $stats['failed']++;
                Cache::put($this->failedKey($profile), true, now()->addHours(self::RETRY_FAILED_AFTER_HOURS));

                if (++$failuresInARow >= self::MAX_FAILURES_IN_A_ROW) {
                    $this->error('Stopped after '.self::MAX_FAILURES_IN_A_ROW.' failures in a row.');

                    break;
                }

                continue;
            }

            $failuresInARow = 0;

            JobProfile::where('email', $profile->email)->update(['last_alerted_at' => now()]);
            $profile->increment('alerts_sent');
            $stats['sent']++;
        }

        $this->table(['Sent', 'No new matches', 'Failed'], [array_values($stats)]);

        return $stats['failed'] > 0 && $stats['sent'] === 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Alerts we may still send in this rolling 24 hours without passing the mail plan's daily limit.
     */
    private function remainingToday(): int
    {
        $sent = JobProfile::where('last_alerted_at', '>', now()->subDay())->distinct()->count('email');

        return max(0, config('jobscraper.alerts_daily_max') - $sent - app(AlertConfirmations::class)->sentToday());
    }

    private function failedKey(JobProfile $profile): string
    {
        return "job-alert-failed:{$profile->id}";
    }

    /**
     * Subscribed profiles due an alert. Only each address's newest confirmed profile counts,
     * so someone who went through the funnel several times gets one email.
     * Whoever has waited longest goes first, so nobody is left out when the daily cap is reached.
     *
     * @return Builder<JobProfile>
     */
    private function dueProfiles(string $frequency): Builder
    {
        return JobProfile::subscribedTo($frequency)
            ->where(fn (Builder $query) => $query->whereNull('last_alerted_at')
                ->orWhere('last_alerted_at', '<=', now()->subHours(self::MIN_GAP_HOURS[$frequency])))
            ->whereRaw('id = (select max(latest.id) from job_profiles as latest where latest.email = job_profiles.email and latest.email_confirmed_at is not null)')
            ->orderBy('last_alerted_at')
            ->orderBy('id');
    }
}

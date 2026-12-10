<?php

namespace App\Console\Commands;

use App\Mail\JobAlert;
use App\Models\JobProfile;
use App\Services\AlertMatcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('alerts:send
    {frequency : daily or weekly}
    {--limit=0 : Stop after this many emails (0 = no limit)}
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

    public function handle(AlertMatcher $matcher): int
    {
        $frequency = $this->argument('frequency');

        if (! array_key_exists($frequency, self::MIN_GAP_HOURS)) {
            $this->error('Frequency must be daily or weekly.');

            return self::INVALID;
        }

        $limit = (int) $this->option('limit');
        $stats = ['sent' => 0, 'no_matches' => 0, 'failed' => 0];

        $this->dueProfiles($frequency)->chunkById(200, function ($profiles) use ($matcher, $frequency, $limit, &$stats) {
            foreach ($profiles as $profile) {
                if ($limit && $stats['sent'] >= $limit) {
                    return false;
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

                    continue;
                }

                JobProfile::where('email', $profile->email)->update(['last_alerted_at' => now()]);
                $profile->increment('alerts_sent');
                $stats['sent']++;
            }
        });

        $this->table(['Sent', 'No new matches', 'Failed'], [array_values($stats)]);

        return $stats['failed'] > 0 && $stats['sent'] === 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Subscribed profiles due an alert. Only each address's newest profile counts,
     * so someone who went through the funnel several times gets one email.
     *
     * @return Builder<JobProfile>
     */
    private function dueProfiles(string $frequency): Builder
    {
        return JobProfile::subscribedTo($frequency)
            ->where(fn (Builder $query) => $query->whereNull('last_alerted_at')
                ->orWhere('last_alerted_at', '<=', now()->subHours(self::MIN_GAP_HOURS[$frequency])))
            ->whereRaw('id = (select max(latest.id) from job_profiles as latest where latest.email = job_profiles.email)');
    }
}

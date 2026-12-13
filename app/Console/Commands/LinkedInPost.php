<?php

namespace App\Console\Commands;

use App\Models\JobListing;
use App\Services\LinkedInService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class LinkedInPost extends Command
{
    protected $signature = 'linkedin:post
                            {--slot=auto : Slot 1-6 or auto}
                            {--dry-run   : Print the post without sending it}';

    protected $description = 'Post 1 job update to LinkedIn (runs 6×/day via scheduler)';

    public function handle(LinkedInService $linkedin): int
    {
        $slot = $this->resolveSlot();
        $jobs = $this->freshJobs($slot);

        if ($jobs->isEmpty()) {
            $this->warn('No fresh jobs to post right now.');

            return self::SUCCESS;
        }

        $content = match ($slot) {
            1 => $this->spotlightPost($jobs->first()),        // 9 AM  — spotlight
            2 => $this->urgentPost($jobs->first()),           // 10 AM — urgent/FOMO
            3 => $this->roundupPost($jobs->take(3)),          // 1 PM  — 3-job roundup
            4 => $this->questionPost($jobs->first()),         // 4 PM  — curiosity hook
            5 => $this->engagementPost($jobs->first()),       // 7 PM  — engagement
            6 => $this->nightPost($jobs->first()),            // 9 PM  — short & punchy
            default => $this->spotlightPost($jobs->first()),
        };

        $this->line($content);

        if ($this->option('dry-run')) {
            $this->info('[dry-run] Post NOT sent.');

            return self::SUCCESS;
        }

        $result = $linkedin->post($content);
        $this->info('Posted! ID: '.($result['id'] ?? json_encode($result)));

        return self::SUCCESS;
    }

    // ── Slot helpers ──────────────────────────────────────────────────────────

    private function resolveSlot(): int
    {
        $opt = $this->option('slot');
        if ($opt !== 'auto') {
            return (int) $opt;
        }
        $hour = (int) now()->setTimezone('Asia/Kolkata')->format('H');

        return match (true) {
            $hour < 10 => 1,
            $hour < 12 => 2,
            $hour < 15 => 3,
            $hour < 19 => 4,
            $hour < 21 => 5,
            default => 6,
        };
    }

    private function freshJobs(int $slot): Collection
    {
        return JobListing::query()
            ->where('is_active', true)
            ->whereNotNull('apply_url')
            ->orderByDesc('rank_score')
            ->orderByDesc('posted_at')
            ->limit($slot === 3 ? 3 : 1)
            ->get();
    }

    // ── Post templates ────────────────────────────────────────────────────────

    private function spotlightPost(JobListing $job): string
    {
        $emoji = $this->roleEmoji($job->title);
        $tags = $this->hashtags($job);
        $url = url("/jobs/{$job->id}");
        $company = $job->company ?: 'A top company';
        $loc = $job->location ?: 'India / Remote';

        return <<<POST
        {$emoji} {$company} is Hiring!

        Role: {$job->title}
        📍 {$loc}
        {$this->salaryLine($job)}
        🔗 Apply here → {$url}

        👇 Comment "INTERESTED" and we'll DM you more details
        🔔 Follow for daily job updates

        {$tags}
        POST;
    }

    private function roundupPost(Collection $jobs): string
    {
        $lines = $jobs->map(fn ($j) => "✅ {$j->title} @ ".($j->company ?: 'Top Company').' → '.url("/jobs/{$j->id}"))->implode("\n");
        $tags = $this->hashtags($jobs->first());
        $siteHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'jobsrightaway.com';

        return <<<POST
        🔥 Fresh Job Alerts — Don't Miss These!

        {$lines}

        More jobs at 👉 {$siteHost}

        ♻️ Repost to help someone in your network
        💬 Tag a friend who's job hunting

        {$tags}
        POST;
    }

    private function engagementPost(JobListing $job): string
    {
        $emoji = $this->roleEmoji($job->title);
        $tags = $this->hashtags($job);
        $url = url("/jobs/{$job->id}");
        $skill = $this->primarySkill($job->title);
        $company = $job->company ?: 'A great company';
        $loc = $job->location ?: 'India / Remote';
        $salary = $this->salaryLine($job);

        return <<<POST
        Hey {$skill} folks 👋

        {$company} is looking for a {$job->title}
        📍 {$loc}
        {$salary}
        Quick apply → {$url}

        💙 Like if you're open to opportunities
        💬 Comment your experience level below
        🔔 Follow @JobsRightAway for daily picks

        {$tags}
        POST;
    }

    private function urgentPost(JobListing $job): string
    {
        $emoji = $this->roleEmoji($job->title);
        $tags = $this->hashtags($job);
        $url = url("/jobs/{$job->id}");
        $company = $job->company ?: 'A top company';
        $loc = $job->location ?: 'India / Remote';
        $salary = $this->salaryLine($job);

        return <<<POST
        ⚡ Just Posted — Don't Scroll Past This!

        {$emoji} {$job->title}
        🏢 {$company}
        📍 {$loc}
        {$salary}
        → Apply now: {$url}

        ♻️ Repost — you might help someone land their dream job
        💬 Tag someone who needs this

        {$tags}
        POST;
    }

    private function questionPost(JobListing $job): string
    {
        $emoji = $this->roleEmoji($job->title);
        $tags = $this->hashtags($job);
        $url = url("/jobs/{$job->id}");
        $skill = $this->primarySkill($job->title);
        $company = $job->company ?: 'A great company';
        $loc = $job->location ?: 'India / Remote';

        return <<<POST
        Are you a {$skill} looking for your next big move? 🤔

        {$emoji} {$company} has an opening:
        → {$job->title}
        📍 {$loc}

        Apply here: {$url}

        💬 What's your notice period? Drop it below 👇
        🔔 Follow for more opportunities like this

        {$tags}
        POST;
    }

    private function nightPost(JobListing $job): string
    {
        $emoji = $this->roleEmoji($job->title);
        $tags = $this->hashtags($job);
        $url = url("/jobs/{$job->id}");
        $company = $job->company ?: 'Top company';

        return <<<POST
        Last job alert of the day 🌙

        {$emoji} {$job->title} at {$company}
        🔗 {$url}

        💙 Like to save for tomorrow
        💬 Comment INTERESTED if you want details
        🔔 Follow @JobsRightAway — new jobs every morning

        {$tags}
        POST;
    }

    // ── Content helpers ───────────────────────────────────────────────────────

    private function salaryLine(JobListing $job): string
    {
        return $job->salary ? "💰 {$job->salary}\n" : '';
    }

    private function roleEmoji(string $title): string
    {
        $t = strtolower($title);

        return match (true) {
            str_contains($t, 'flutter') => '📱',
            str_contains($t, 'android') => '🤖',
            str_contains($t, 'ios') => '🍎',
            str_contains($t, 'react') => '⚛️',
            str_contains($t, 'ai') || str_contains($t, 'machine learning') => '🧠',
            str_contains($t, 'manager') || str_contains($t, 'lead') => '🏆',
            str_contains($t, 'backend') => '⚙️',
            str_contains($t, 'frontend') => '🎨',
            str_contains($t, 'devops') => '🔧',
            default => '🚀',
        };
    }

    private function primarySkill(string $title): string
    {
        $t = strtolower($title);

        return match (true) {
            str_contains($t, 'flutter') => 'Flutter devs',
            str_contains($t, 'android') => 'Android devs',
            str_contains($t, 'ios') => 'iOS devs',
            str_contains($t, 'react native') => 'React Native devs',
            str_contains($t, 'react') => 'React devs',
            str_contains($t, 'ai') || str_contains($t, 'ml') => 'AI/ML folks',
            str_contains($t, 'manager') => 'engineering managers',
            str_contains($t, 'lead') => 'tech leads',
            default => 'developers',
        };
    }

    private function hashtags(JobListing $job): string
    {
        $base = ['#Hiring', '#JobAlert', '#TechJobs', '#JobSearch', '#NowHiring'];
        $role = [];
        $t = strtolower((string) $job->title);

        if (str_contains($t, 'flutter')) {
            $role = ['#FlutterDeveloper', '#FlutterJobs', '#MobileDev'];
        } elseif (str_contains($t, 'android')) {
            $role = ['#AndroidDev', '#AndroidJobs', '#MobileDev'];
        } elseif (str_contains($t, 'ios')) {
            $role = ['#iOSDeveloper', '#iOSJobs', '#MobileDev'];
        } elseif (str_contains($t, 'react')) {
            $role = ['#ReactJS', '#ReactNative', '#FrontendDev'];
        } elseif (str_contains($t, 'ai') || str_contains($t, 'machine learning')) {
            $role = ['#ArtificialIntelligence', '#MachineLearning', '#AIJobs'];
        } elseif (str_contains($t, 'manager') || str_contains($t, 'lead')) {
            $role = ['#EngineeringManager', '#TechLead', '#Leadership'];
        } else {
            $role = ['#SoftwareEngineer', '#SoftwareDeveloper', '#Developer'];
        }

        $location = $job->is_india ? ['#IndiaJobs', '#India', '#WorkFromIndia'] : ['#RemoteWork', '#RemoteJobs'];

        $all = array_merge($base, $role, $location);
        shuffle($all);

        return implode(' ', array_slice($all, 0, 8));
    }
}

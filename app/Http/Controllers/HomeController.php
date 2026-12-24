<?php

namespace App\Http\Controllers;

use App\Enums\JobCategory;
use App\Models\JobListing;
use App\Models\JobProfile;
use App\Services\HelpCenter;
use App\Services\JobFacets;
use App\Services\LandingPages;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(JobFacets $facets, HelpCenter $helpCenter): View
    {
        $latest = JobListing::active()->with('skills')
            ->where('posted_at', '>=', now()->subDays(14)->toDateString())
            ->where('category', '!=', JobCategory::Other)
            ->recommended()->limit(9)->get();

        if ($latest->count() < 3) {
            $latest = JobListing::active()->with('skills')->where('category', '!=', JobCategory::Other)->latest('posted_at')->latest('id')->limit(9)->get();
        }

        $categoryCounts = $facets->counts('category');
        $focus = $facets->focusCounts();

        return view('home', [
            'stats' => $facets->stats(),
            'latest' => $latest,
            'heroJobs' => $latest->take(3),
            'pickedForYou' => $this->pickedForYou(),
            'categories' => collect($categoryCounts)
                ->map(fn (int $total, string $value) => ['category' => JobCategory::from($value), 'total' => $total])
                ->reject(fn (array $item) => $item['category'] === JobCategory::Other)
                ->sortBy(fn (array $item) => $item['category']->isPriority() ? 0 : 1)
                ->values(),
            'topPicks' => [
                ['label' => 'Flutter', 'icon' => '🦋', 'total' => $focus['flutter'], 'url' => app(LandingPages::class)->url(['skills' => ['flutter']])],
                ['label' => 'Mobile apps', 'icon' => JobCategory::Mobile->icon(), 'total' => $categoryCounts[JobCategory::Mobile->value] ?? 0, 'url' => app(LandingPages::class)->url(['category' => JobCategory::Mobile->value])],
                ['label' => 'AI & ML', 'icon' => JobCategory::Ai->icon(), 'total' => $categoryCounts[JobCategory::Ai->value] ?? 0, 'url' => app(LandingPages::class)->url(['category' => JobCategory::Ai->value])],
                ['label' => 'Managers & leads', 'icon' => JobCategory::Management->icon(), 'total' => $categoryCounts[JobCategory::Management->value] ?? 0, 'url' => app(LandingPages::class)->url(['category' => JobCategory::Management->value])],
                ['label' => 'Remote', 'icon' => '🌍', 'total' => $facets->stats()['remote'], 'url' => app(LandingPages::class)->url(['mode' => ['remote']])],
                ['label' => 'India', 'icon' => '🛕', 'total' => $focus['india'], 'url' => app(LandingPages::class)->url(['india' => 1])],
            ],
            'skills' => $facets->topSkills(30),
            'companies' => $facets->topCompanies(12),
            'locations' => $facets->topLocations(8),
            'places' => app(LandingPages::class)->places(),
            'guides' => array_slice(array_values($helpCenter->byTopic(HelpCenter::TOPIC_CAREER)), 0, 6),
            'questions' => array_slice(array_values($helpCenter->all()), 0, 4),
        ]);
    }

    /**
     * Up to 6 jobs curated for the authenticated user's profile, or null when not applicable.
     *
     * @return Collection<int, JobListing>|null
     */
    private function pickedForYou(): ?Collection
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        /** @var JobProfile|null $profile */
        $profile = $user->profile;

        if (! $profile || empty($profile->skills)) {
            return null;
        }

        $cacheKey = "picked_for_you.{$user->id}.".md5(implode(',', (array) $profile->skills).($profile->work_mode_preference ?? '').($profile->desired_job_type ?? ''));

        $jobs = Cache::remember($cacheKey, 300, function () use ($profile) {
            $jobs = JobListing::active()->with('skills')
                ->forProfile($profile)
                ->limit(6)
                ->get();

            // Fall back to skill-only match if mode/type filters left too few results.
            if ($jobs->count() < 3) {
                $skillNames = collect((array) ($profile->skills ?? []))->filter()->values()->all();
                $jobs = JobListing::active()->with('skills')
                    ->whereHas('skills', fn ($q) => $q->whereIn('name', $skillNames))
                    ->recommended()
                    ->limit(6)
                    ->get();
            }

            return $jobs->isNotEmpty() ? $jobs : null;
        });

        return $jobs;
    }
}

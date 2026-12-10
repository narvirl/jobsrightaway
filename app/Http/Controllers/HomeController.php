<?php

namespace App\Http\Controllers;

use App\Enums\JobCategory;
use App\Models\JobListing;
use App\Services\JobFacets;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(JobFacets $facets): View
    {
        $latest = JobListing::active()->with('skills')
            ->where('posted_at', '>=', now()->subDays(14)->toDateString())
            ->recommended()->limit(9)->get();

        if ($latest->count() < 3) {
            $latest = JobListing::active()->with('skills')->latest('posted_at')->latest('id')->limit(9)->get();
        }

        $categoryCounts = $facets->counts('category');
        $focus = $facets->focusCounts();

        return view('home', [
            'stats' => $facets->stats(),
            'latest' => $latest,
            'heroJobs' => $latest->take(3),
            'categories' => collect($categoryCounts)
                ->map(fn (int $total, string $value) => ['category' => JobCategory::from($value), 'total' => $total])
                ->reject(fn (array $item) => $item['category'] === JobCategory::Other)
                ->sortBy(fn (array $item) => $item['category']->isPriority() ? 0 : 1)
                ->values(),
            'topPicks' => [
                ['label' => 'Flutter', 'icon' => '🦋', 'total' => $focus['flutter'], 'url' => route('jobs.index', ['skills' => ['flutter']])],
                ['label' => 'Mobile apps', 'icon' => JobCategory::Mobile->icon(), 'total' => $categoryCounts[JobCategory::Mobile->value] ?? 0, 'url' => route('jobs.index', ['category' => JobCategory::Mobile->value])],
                ['label' => 'AI & ML', 'icon' => JobCategory::Ai->icon(), 'total' => $categoryCounts[JobCategory::Ai->value] ?? 0, 'url' => route('jobs.index', ['category' => JobCategory::Ai->value])],
                ['label' => 'Managers & leads', 'icon' => JobCategory::Management->icon(), 'total' => $categoryCounts[JobCategory::Management->value] ?? 0, 'url' => route('jobs.index', ['category' => JobCategory::Management->value])],
                ['label' => 'Remote', 'icon' => '🌍', 'total' => $facets->stats()['remote'], 'url' => route('jobs.index', ['mode' => ['remote']])],
                ['label' => 'India', 'icon' => '🛕', 'total' => $focus['india'], 'url' => route('jobs.index', ['india' => 1])],
            ],
            'skills' => $facets->topSkills(30),
            'companies' => $facets->topCompanies(12),
            'locations' => $facets->topLocations(8),
        ]);
    }
}

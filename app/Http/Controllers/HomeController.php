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
        $latest = JobListing::active()->with('skills')->latest('posted_at')->latest('id')->limit(9)->get();

        return view('home', [
            'stats' => $facets->stats(),
            'latest' => $latest,
            'heroJobs' => $latest->take(3),
            'categories' => collect($facets->counts('category'))
                ->map(fn (int $total, string $value) => ['category' => JobCategory::from($value), 'total' => $total])
                ->reject(fn (array $item) => $item['category'] === JobCategory::Other)
                ->values(),
            'skills' => $facets->topSkills(30),
            'companies' => $facets->topCompanies(12),
            'locations' => $facets->topLocations(8),
        ]);
    }
}

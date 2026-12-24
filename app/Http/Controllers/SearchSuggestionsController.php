<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\Skill;
use App\Services\CityNames;
use App\Services\SearchText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchSuggestionsController extends Controller
{
    public function query(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));

        if (strlen($q) < 2 || ! SearchText::isSearchable($q)) {
            return response()->json([]);
        }

        $like = '%'.SearchText::withoutWildcards($q).'%';

        $titles = JobListing::active()
            ->where('title', 'like', $like)
            ->distinct()
            ->orderByRaw('COUNT(*) DESC')
            ->groupBy('title')
            ->limit(4)
            ->pluck('title')
            ->map(fn ($t) => ['label' => $t, 'type' => 'title']);

        $companies = JobListing::active()
            ->where('company', 'like', $like)
            ->distinct()
            ->orderByRaw('COUNT(*) DESC')
            ->groupBy('company')
            ->limit(3)
            ->pluck('company')
            ->map(fn ($c) => ['label' => $c, 'type' => 'company']);

        $skills = Skill::where('name', 'like', $like)
            ->limit(3)
            ->pluck('name')
            ->map(fn ($s) => ['label' => $s, 'type' => 'skill']);

        return response()->json(
            $titles->merge($companies)->merge($skills)->values()
        );
    }

    public function location(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));

        if (strlen($q) < 2 || ! SearchText::isSearchable($q)) {
            return response()->json([]);
        }

        $spellings = CityNames::spellings($q);

        $suggestions = JobListing::active()
            ->where(function ($query) use ($spellings) {
                foreach ($spellings as $spelling) {
                    $query->orWhere('location', 'like', '%'.SearchText::withoutWildcards($spelling).'%');
                }
            })
            ->distinct()
            ->orderByRaw('COUNT(*) DESC')
            ->groupBy('location')
            ->limit(6)
            ->pluck('location')
            ->prepend('Remote')
            ->unique()
            ->filter(fn ($l) => Str::contains($l, $spellings, ignoreCase: true))
            ->values();

        return response()->json($suggestions);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchSuggestionsController extends Controller
{
    public function query(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $like = '%'.$q.'%';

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

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $suggestions = JobListing::active()
            ->where('location', 'like', '%'.$q.'%')
            ->distinct()
            ->orderByRaw('COUNT(*) DESC')
            ->groupBy('location')
            ->limit(6)
            ->pluck('location')
            ->prepend('Remote')
            ->unique()
            ->filter(fn ($l) => str_contains(strtolower($l), strtolower($q)))
            ->values();

        return response()->json($suggestions);
    }
}

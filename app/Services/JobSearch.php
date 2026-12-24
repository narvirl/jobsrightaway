<?php

namespace App\Services;

use App\Models\JobListing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Scout\Engines\DatabaseEngine;

/**
 * The public job search: keywords go through Laravel Scout, the filters and sort orders stay in SQL.
 *
 * With the database driver (the default) Scout runs it all as one query. With an external engine
 * such as Meilisearch, Scout returns the best matching ids and the database applies the filters to
 * them, so filters keep working without any filterable attributes set up in the engine.
 */
class JobSearch
{
    /**
     * The most hits an external engine is asked for before the filters narrow them down.
     */
    public const MAX_ENGINE_HITS = 1000;

    /**
     * @param  array{q?: ?string, location?: ?string, type?: array<int, string>, mode?: array<int, string>, level?: array<int, string>, category?: ?string, india?: bool, skills?: array<int, string>, posted?: ?int, salary?: bool, company?: ?string}  $filters
     * @param  'recommended'|'newest'|'relevant'|'popular'  $sort
     * @return LengthAwarePaginator<int, JobListing>
     */
    public function paginate(array $filters, string $sort, int $perPage = 20): LengthAwarePaginator
    {
        $keywords = trim((string) ($filters['q'] ?? ''));

        $constrain = function (Builder $query) use ($filters, $sort, $keywords): void {
            $query->active()->filter($filters)->with('skills');
            $this->applySort($query, $sort, $keywords);
        };

        if ($keywords === '') {
            $query = JobListing::query();
            $constrain($query);

            return $query->paginate($perPage);
        }

        // A search for symbols alone ("%", "_") would match every job, so it finds none.
        if (! SearchText::isSearchable($keywords)) {
            return JobListing::query()->whereRaw('1 = 0')->paginate($perPage);
        }

        $keywords = SearchText::withoutWildcards($keywords);
        $search = JobListing::search($keywords);

        if ($search->model->searchableUsing() instanceof DatabaseEngine) {
            return $search->query($constrain)->paginate($perPage);
        }

        $ids = $search->take(self::MAX_ENGINE_HITS)->keys()->all();

        $query = JobListing::query()->whereKey($ids);
        if ($sort === 'relevant' && $ids !== []) {
            $this->orderByEngineRank($query, $ids);
        }
        $constrain($query);

        return $query->paginate($perPage);
    }

    /**
     * @param  'recommended'|'newest'|'relevant'|'popular'  $sort
     */
    private function applySort(Builder $query, string $sort, string $keywords): void
    {
        match ($sort) {
            'popular' => $query->orderByDesc('views')->latest('posted_at'),
            'recommended' => $query->recommended(),
            'relevant' => $query
                ->orderByRaw('case when title like ? then 0 else 1 end', ['%'.$keywords.'%'])
                ->latest('posted_at'),
            default => $query->latest('posted_at')->latest('id'),
        };
    }

    /**
     * Keep the external engine's relevance order ahead of the fallback sort.
     *
     * @param  list<int|string>  $ids
     */
    private function orderByEngineRank(Builder $query, array $ids): void
    {
        $cases = collect($ids)->map(fn ($id, int $rank) => 'when '.(int) $id.' then '.$rank)->implode(' ');

        $query->orderByRaw("case {$query->getModel()->getQualifiedKeyName()} {$cases} end");
    }
}

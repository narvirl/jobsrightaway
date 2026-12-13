<?php

namespace App\Services;

use Laravel\Scout\Builder;
use Laravel\Scout\Engines\DatabaseEngine;

/**
 * Scout's database engine, matching every word of the search on its own.
 *
 * The stock engine looks for the whole search string in one column, so "senior flutter" would miss
 * "Senior Mobile Developer" tagged with Flutter. Here each word must appear in at least one of the
 * searchable columns, which is how the job search behaved before it moved to Scout.
 */
class KeywordDatabaseEngine extends DatabaseEngine
{
    /**
     * Add one text constraint per word of the search, so all of them must match.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $prefixColumns
     * @param  array<int, string>  $fullTextColumns
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected function addTextSearchConstraints($query, Builder $builder, array $columns, array $prefixColumns = [], array $fullTextColumns = [])
    {
        $words = preg_split('/\s+/', trim((string) $builder->query), -1, PREG_SPLIT_NO_EMPTY);

        if (count($words) < 2) {
            return parent::addTextSearchConstraints($query, $builder, $columns, $prefixColumns, $fullTextColumns);
        }

        foreach ($words as $word) {
            $wordBuilder = clone $builder;
            $wordBuilder->query = $word;

            parent::addTextSearchConstraints($query, $wordBuilder, $columns, $prefixColumns, $fullTextColumns);
        }

        return $query;
    }
}

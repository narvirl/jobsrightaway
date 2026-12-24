<?php

namespace App\Services;

/**
 * Makes text typed by visitors safe to use in a LIKE search.
 */
class SearchText
{
    /**
     * The text with LIKE's wildcard characters turned into spaces, so "100%" doesn't match everything.
     */
    public static function withoutWildcards(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace(['%', '_', '\\'], ' ', $text)));
    }

    /**
     * Whether the text has anything to search for: at least one letter or digit.
     */
    public static function isSearchable(string $text): bool
    {
        return preg_match('/[\pL\pN]/u', $text) === 1;
    }
}

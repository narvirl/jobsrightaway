<?php

namespace App\Services;

use App\Enums\JobCategory;
use Illuminate\Support\Str;

/**
 * Offers a corrected search when a keyword search finds nothing ("softwre engneer" => "software engineer").
 */
class SpellingSuggester
{
    private const MIN_WORD_LENGTH = 4;

    /** Common words of job titles that are neither a skill nor a category keyword. */
    private const TITLE_WORDS = ['senior', 'junior', 'intern', 'internship', 'lead', 'principal', 'staff', 'remote', 'web', 'application', 'project', 'product', 'business', 'consultant', 'administrator', 'database', 'network', 'support', 'operations', 'technical', 'science'];

    /**
     * The search with misspelled words replaced, or null when there is nothing better to offer.
     */
    public function suggest(string $search): ?string
    {
        $words = preg_split('/\s+/', Str::lower(trim($search)), -1, PREG_SPLIT_NO_EMPTY);
        $corrected = array_map($this->correct(...), $words);

        return $corrected === $words ? null : implode(' ', $corrected);
    }

    private function correct(string $word): string
    {
        $known = $this->knownWords();

        if (strlen($word) < self::MIN_WORD_LENGTH || strlen($word) > 40 || in_array($word, $known, true)) {
            return $word;
        }

        $allowed = strlen($word) >= 7 ? 2 : 1;
        $best = $word;
        $bestDistance = $allowed + 1;

        foreach ($known as $candidate) {
            $distance = levenshtein($word, $candidate);

            if ($distance < $bestDistance) {
                [$best, $bestDistance] = [$candidate, $distance];
            }
        }

        return $best;
    }

    /**
     * @return list<string>
     */
    private function knownWords(): array
    {
        return once(fn () => collect(array_keys(JobClassifier::SKILLS))
            ->merge(collect(JobCategory::cases())->flatMap(fn (JobCategory $category) => $category->keywords()))
            ->merge(self::TITLE_WORDS)
            ->flatMap(fn (string $phrase) => preg_split('/[\s\/]+/', Str::lower($phrase)))
            ->filter(fn (string $word) => strlen($word) >= self::MIN_WORD_LENGTH)
            ->unique()
            ->values()
            ->all());
    }
}

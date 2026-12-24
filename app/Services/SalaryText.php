<?php

namespace App\Services;

/**
 * Tidies the salary text of scraped jobs for display.
 */
class SalaryText
{
    /**
     * "90000-140000 USD" becomes "90,000 - 140,000 USD". Numbers that already have separators stay as they are.
     */
    public static function format(?string $salary): ?string
    {
        if ($salary === null || self::isPlaceholder($salary)) {
            return null;
        }

        $salary = preg_replace_callback('/(?<![\d.,])\d{5,9}(?![\d,])/', fn (array $match) => number_format((int) $match[0]), $salary);

        return preg_replace('/(?<=\d)-(?=\d)/', ' - ', $salary);
    }

    /**
     * Whether the amounts are only fillers a recruiter typed to get past a required field ("AED1 - AED1 per year").
     */
    public static function isPlaceholder(string $salary): bool
    {
        preg_match_all('/\d[\d,]*(?:\.\d+)?/', $salary, $matches);

        return $matches[0] !== []
            && ! preg_match('/\d\s*(?:k|l|m|cr|lpa|lakhs?|lacs?|crores?)\b/i', $salary)
            && max(array_map(fn (string $number) => (float) str_replace(',', '', $number), $matches[0])) <= 1;
    }
}

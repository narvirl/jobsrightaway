<?php

namespace App\Services;

/**
 * Turns a free-text salary ("₹8-12 LPA", "$120k - $150k a year", "€4,000/month") into a
 * schema.org MonetaryAmount. It answers null whenever the text is not clear enough, because a
 * wrong salary in Google for Jobs is worse than none.
 */
class SalaryParser
{
    private const CURRENCIES = [
        'INR' => '/₹|\binr\b|\brs\.?(?=\s*\d)|\blpa\b|\blakhs?\b|\blacs?\b/iu',
        'CAD' => '/\bcad\b|c\$/i',
        'AUD' => '/\baud\b|a\$/i',
        'SGD' => '/\bsgd\b|s\$/i',
        'EUR' => '/€|\beur\b/iu',
        'GBP' => '/£|\bgbp\b/iu',
        'USD' => '/\$|\busd\b/i',
    ];

    /** Lowest yearly amount we accept as a real annual figure when the text names no period. */
    private const MIN_ANNUAL = ['INR' => 100000, 'default' => 10000];

    /**
     * @return array{'@type': string, currency: string, value: array<string, mixed>}|null
     */
    public function parse(?string $text): ?array
    {
        $text = trim((string) $text);

        if ($text === '' || mb_strlen($text) > 120) {
            return null;
        }

        $currency = $this->currency($text);
        $amounts = $this->amounts($text);

        if ($currency === null || $amounts === [] || count($amounts) > 2) {
            return null;
        }

        $unit = $this->unit($text);
        $min = min($amounts);
        $max = max($amounts);

        if ($unit === null) {
            if ($min < (self::MIN_ANNUAL[$currency] ?? self::MIN_ANNUAL['default'])) {
                return null;
            }
            $unit = 'YEAR';
        }

        $value = ['@type' => 'QuantitativeValue', 'unitText' => $unit];
        if ($min === $max) {
            $value['value'] = $min;
        } else {
            $value['minValue'] = $min;
            $value['maxValue'] = $max;
        }

        return ['@type' => 'MonetaryAmount', 'currency' => $currency, 'value' => $value];
    }

    private function currency(string $text): ?string
    {
        foreach (self::CURRENCIES as $code => $pattern) {
            if (preg_match($pattern, $text)) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Amounts in whole currency units. A multiplier written once ("8-12 LPA", "$120-150k") applies to both ends.
     *
     * @return list<int>
     */
    private function amounts(string $text): array
    {
        preg_match_all('/(\d[\d,]*(?:\.\d+)?)\s*(k\b|lpa\b|lakhs?\b|lacs?\b|l\b|cr\b|crores?\b|m\b)?/i', $text, $matches, PREG_SET_ORDER);

        $numbers = [];
        foreach ($matches as $match) {
            $numbers[] = ['number' => (float) str_replace(',', '', $match[1]), 'suffix' => strtolower($match[2] ?? '')];
        }

        $sharedSuffix = collect($numbers)->pluck('suffix')->filter()->last() ?? '';

        $amounts = [];
        foreach ($numbers as $number) {
            $multiplier = match ($number['suffix'] ?: $sharedSuffix) {
                'k' => 1000,
                'l', 'lpa', 'lakh', 'lakhs', 'lac', 'lacs' => 100000,
                'cr', 'crore', 'crores' => 10000000,
                'm' => 1000000,
                default => 1,
            };
            $amount = (int) round($number['number'] * $multiplier);

            if ($amount > 0) {
                $amounts[] = $amount;
            }
        }

        return $amounts;
    }

    private function unit(string $text): ?string
    {
        return match (true) {
            (bool) preg_match('/\b(per\s+hour|an?\s+hour|hourly|\/\s*h(ou)?r|ph)\b/i', $text) => 'HOUR',
            (bool) preg_match('/\b(per\s+month|a\s+month|monthly|\/\s*mo(nth)?|pm)\b/i', $text) => 'MONTH',
            (bool) preg_match('/\b(per\s+(year|annum)|a\s+year|annual(ly)?|yearly|\/\s*(yr|year)|p\.?a\.?|lpa|ctc)\b/i', $text) => 'YEAR',
            (bool) preg_match('/\b(lakhs?|lacs?)\b/i', $text) => 'YEAR',
            default => null,
        };
    }
}

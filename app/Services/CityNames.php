<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Cities known by more than one name, and the country of Gulf cities that job boards file under the UAE.
 */
class CityNames
{
    /** Spellings of the same city; a search for one finds jobs that use any of them. */
    private const SAME_CITY = [
        ['bangalore', 'bengaluru'],
        ['gurgaon', 'gurugram'],
        ['mumbai', 'bombay'],
        ['chennai', 'madras'],
        ['kolkata', 'calcutta'],
        ['thiruvananthapuram', 'trivandrum'],
        ['kochi', 'cochin'],
        ['mysore', 'mysuru'],
        ['mangalore', 'mangaluru'],
        ['vadodara', 'baroda'],
        ['visakhapatnam', 'vizag'],
        ['puducherry', 'pondicherry'],
        ['prayagraj', 'allahabad'],
    ];

    /** Gulf cities outside the UAE, which Michael Page's UAE site lists as "City, UAE". */
    private const GULF_CITIES = [
        'Saudi Arabia' => ['riyadh', 'jeddah', 'dammam', 'khobar', 'al khobar', 'dhahran', 'jubail', 'mecca', 'makkah', 'medina', 'tabuk', 'neom'],
        'Qatar' => ['doha', 'lusail'],
        'Kuwait' => ['kuwait city'],
        'Bahrain' => ['manama'],
        'Oman' => ['muscat'],
    ];

    /**
     * The location as typed, plus the same text with each other name of a city it mentions.
     *
     * @return non-empty-list<string>
     */
    public static function spellings(string $location): array
    {
        $lower = Str::lower($location);

        foreach (self::SAME_CITY as $names) {
            foreach ($names as $name) {
                if (preg_match('/(?<!\pL)'.$name.'(?!\pL)/u', $lower)) {
                    return array_map(fn (string $other) => $other === $name ? $location : str_replace($name, $other, $lower), $names);
                }
            }
        }

        return [$location];
    }

    /**
     * "Jeddah, UAE" becomes "Jeddah, Saudi Arabia"; every other location is returned unchanged.
     */
    public static function correctCountry(string $location): string
    {
        if (! preg_match('/^(.+?),\s*(?:UAE|United Arab Emirates)$/iu', $location, $match)) {
            return $location;
        }

        foreach (self::GULF_CITIES as $country => $cities) {
            if (in_array(Str::lower(trim($match[1])), $cities, true)) {
                return trim($match[1]).', '.$country;
            }
        }

        return $location;
    }
}

<?php

namespace App\Services;

use App\Models\JobListing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * The countries and cities that have their own jobs page. It decides which free-text job
 * locations belong to each place, so "Germany" also finds jobs that only say "Berlin", while
 * "Berlin, NJ" stays in the United States.
 */
class JobPlaces
{
    private const LOCATIONS_TTL_SECONDS = 900;

    /**
     * URL word => the place's name, ISO country and the cities that are often written without
     * a country. A place with "city" set covers only those cities, not the whole country.
     */
    private const PLACES = [
        'germany' => ['name' => 'Germany', 'country' => 'DE', 'cities' => ['berlin', 'munich', 'münchen', 'hamburg', 'frankfurt', 'cologne', 'köln', 'stuttgart', 'düsseldorf', 'dusseldorf', 'leipzig', 'dresden', 'nuremberg', 'nürnberg', 'hannover', 'bremen', 'dortmund', 'karlsruhe', 'mannheim', 'potsdam', 'bonn']],
        'berlin' => ['name' => 'Berlin', 'country' => 'DE', 'cities' => ['berlin'], 'city' => true],
        'munich' => ['name' => 'Munich', 'country' => 'DE', 'cities' => ['munich', 'münchen'], 'city' => true],
        'austria' => ['name' => 'Austria', 'country' => 'AT', 'cities' => ['vienna', 'wien', 'graz', 'linz', 'salzburg', 'innsbruck']],
        'switzerland' => ['name' => 'Switzerland', 'country' => 'CH', 'cities' => ['zurich', 'zürich', 'geneva', 'genève', 'basel', 'lausanne', 'bern', 'zug']],
        'uk' => ['name' => 'the UK', 'country' => 'GB', 'cities' => ['london', 'manchester', 'edinburgh', 'glasgow', 'bristol', 'leeds', 'liverpool', 'belfast', 'cardiff']],
        'ireland' => ['name' => 'Ireland', 'country' => 'IE', 'cities' => ['dublin', 'cork', 'galway', 'limerick']],
        'netherlands' => ['name' => 'the Netherlands', 'country' => 'NL', 'cities' => ['amsterdam', 'rotterdam', 'utrecht', 'eindhoven', 'the hague', 'den haag']],
        'belgium' => ['name' => 'Belgium', 'country' => 'BE', 'cities' => ['brussels', 'antwerp', 'ghent']],
        'france' => ['name' => 'France', 'country' => 'FR', 'cities' => ['paris', 'lyon', 'toulouse', 'bordeaux', 'lille', 'nantes', 'marseille']],
        'spain' => ['name' => 'Spain', 'country' => 'ES', 'cities' => ['madrid', 'barcelona', 'málaga', 'malaga', 'sevilla', 'seville']],
        'portugal' => ['name' => 'Portugal', 'country' => 'PT', 'cities' => ['lisbon', 'lisboa', 'braga']],
        'italy' => ['name' => 'Italy', 'country' => 'IT', 'cities' => ['milan', 'milano', 'rome', 'roma', 'turin', 'torino', 'bologna']],
        'poland' => ['name' => 'Poland', 'country' => 'PL', 'cities' => ['warsaw', 'warszawa', 'krakow', 'kraków', 'wroclaw', 'wrocław', 'gdansk', 'gdańsk', 'poznan', 'poznań']],
        'sweden' => ['name' => 'Sweden', 'country' => 'SE', 'cities' => ['stockholm', 'gothenburg', 'göteborg', 'malmö', 'malmo']],
        'usa' => ['name' => 'the USA', 'country' => 'US', 'cities' => ['new york', 'new york city', 'nyc', 'san francisco', 'san francisco bay area', 'los angeles', 'seattle', 'chicago', 'boston', 'austin', 'denver', 'atlanta', 'dallas', 'houston', 'miami', 'palo alto', 'mountain view', 'california', 'texas']],
        'canada' => ['name' => 'Canada', 'country' => 'CA', 'cities' => ['toronto', 'vancouver', 'montreal', 'montréal', 'ottawa', 'calgary', 'ontario', 'british columbia', 'quebec']],
        'australia' => ['name' => 'Australia', 'country' => 'AU', 'cities' => ['sydney', 'melbourne', 'brisbane', 'perth', 'adelaide', 'canberra']],
        'singapore' => ['name' => 'Singapore', 'country' => 'SG', 'cities' => []],
        'hong-kong' => ['name' => 'Hong Kong', 'country' => 'HK', 'cities' => []],
        'china' => ['name' => 'China', 'country' => 'CN', 'cities' => ['shanghai', 'beijing', 'shenzhen', 'guangzhou', 'hangzhou', 'chengdu']],
        'japan' => ['name' => 'Japan', 'country' => 'JP', 'cities' => ['tokyo', 'osaka', 'kyoto']],
        'malaysia' => ['name' => 'Malaysia', 'country' => 'MY', 'cities' => ['kuala lumpur', 'penang', 'selangor', 'cyberjaya', 'petaling jaya']],
        'uae' => ['name' => 'the UAE', 'country' => 'AE', 'cities' => ['dubai', 'abu dhabi', 'sharjah']],
    ];

    /**
     * @return array<string, array{name: string, country: string, cities: list<string>, city?: bool}>
     */
    public static function all(): array
    {
        return self::PLACES;
    }

    /**
     * The place a visitor means by a location search ("germany", "Deutschland", "München"), if it has a page.
     */
    public static function resolve(?string $search): ?string
    {
        $search = Str::lower(trim((string) $search));

        if ($search === '') {
            return null;
        }

        $country = app(LocationParser::class)->countryCode($search);

        foreach (self::PLACES as $slug => $place) {
            $isCity = $place['city'] ?? false;

            if ($isCity ? in_array($search, $place['cities'], true) : $country === $place['country']) {
                return $slug;
            }
        }

        return null;
    }

    /**
     * Every place a job location belongs to: "Berlin, Germany" is in both Germany and Berlin.
     *
     * @return list<string>
     */
    public function placesFor(?string $location): array
    {
        $location = trim((string) $location);

        if ($location === '') {
            return [];
        }

        $countries = $this->countries($location);

        return array_keys(array_filter(self::PLACES, fn (array $place) => in_array($place['country'], $countries, true)
            && (! ($place['city'] ?? false) || $this->names($location, $place['cities']))));
    }

    /**
     * The exact location texts of live jobs that belong to a place.
     *
     * @return list<string>
     */
    public function locations(string $slug): array
    {
        $cached = Cache::get($this->cacheKey($slug));

        if ($cached !== null) {
            return $cached;
        }

        $byPlace = array_fill_keys(array_keys(self::PLACES), []);

        foreach (JobListing::active()->whereNotNull('location')->distinct()->pluck('location') as $location) {
            foreach ($this->placesFor($location) as $place) {
                $byPlace[$place][] = $location;
            }
        }

        foreach ($byPlace as $place => $locations) {
            Cache::put($this->cacheKey($place), $locations, self::LOCATIONS_TTL_SECONDS);
        }

        return $byPlace[$slug] ?? [];
    }

    /**
     * ISO codes of the countries a location is in. Cities only count when the text names no country.
     *
     * @return list<string>
     */
    private function countries(string $location): array
    {
        $parser = app(LocationParser::class);

        // "Berlin, DE" reads as Delaware to the parser, so a known city with its own country code comes first.
        if (preg_match('/,\s*([A-Z]{2})$/', $location, $code)) {
            foreach (self::PLACES as $place) {
                if ($place['country'] === $code[1] && $this->names($location, $place['cities'])) {
                    return [$place['country']];
                }
            }
        }

        $named = $parser->countryCodesMentioned($location);

        if ($named !== []) {
            // "Hong Kong, China" is a Hong Kong job.
            return in_array('HK', $named, true) ? array_values(array_diff($named, ['CN'])) : $named;
        }

        return collect(self::PLACES)
            ->filter(fn (array $place) => $this->names($location, $place['cities']))
            ->pluck('country')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $cities
     */
    private function names(string $location, array $cities): bool
    {
        if ($cities === []) {
            return false;
        }

        $pattern = implode('|', array_map(fn (string $city) => preg_quote($city, '/'), $cities));

        return preg_match('/(?<!\pL)(?:'.$pattern.')(?!\pL)/iu', $location) === 1;
    }

    private function cacheKey(string $slug): string
    {
        return "job-places.locations.{$slug}";
    }
}

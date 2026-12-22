<?php

namespace App\Services;

/**
 * Reads the free-text location of a scraped job ("Bengaluru, Karnataka, India", "Austin, TX",
 * "Remote - Germany") into locality, region and ISO country, for JobPosting addresses. It only
 * reports what the text says: nothing is guessed when the text names no country.
 */
class LocationParser
{
    /** Country name or common alias => ISO 3166-1 alpha-2 code. */
    private const COUNTRIES = [
        'india' => 'IN', 'united states' => 'US', 'united states of america' => 'US', 'usa' => 'US', 'us' => 'US', 'u.s.' => 'US', 'u.s.a.' => 'US',
        'united kingdom' => 'GB', 'uk' => 'GB', 'u.k.' => 'GB', 'england' => 'GB', 'scotland' => 'GB', 'wales' => 'GB', 'great britain' => 'GB', 'britain' => 'GB',
        'canada' => 'CA', 'germany' => 'DE', 'deutschland' => 'DE', 'france' => 'FR', 'spain' => 'ES', 'portugal' => 'PT', 'italy' => 'IT',
        'netherlands' => 'NL', 'the netherlands' => 'NL', 'belgium' => 'BE', 'ireland' => 'IE', 'switzerland' => 'CH', 'austria' => 'AT',
        'sweden' => 'SE', 'norway' => 'NO', 'denmark' => 'DK', 'finland' => 'FI', 'poland' => 'PL', 'czech republic' => 'CZ', 'czechia' => 'CZ',
        'romania' => 'RO', 'hungary' => 'HU', 'greece' => 'GR', 'ukraine' => 'UA', 'estonia' => 'EE', 'lithuania' => 'LT', 'latvia' => 'LV',
        'bulgaria' => 'BG', 'croatia' => 'HR', 'serbia' => 'RS', 'turkey' => 'TR', 'türkiye' => 'TR', 'israel' => 'IL',
        'united arab emirates' => 'AE', 'uae' => 'AE', 'saudi arabia' => 'SA', 'qatar' => 'QA', 'kuwait' => 'KW', 'bahrain' => 'BH', 'oman' => 'OM',
        'egypt' => 'EG', 'south africa' => 'ZA', 'nigeria' => 'NG', 'kenya' => 'KE', 'morocco' => 'MA',
        'australia' => 'AU', 'new zealand' => 'NZ', 'singapore' => 'SG', 'malaysia' => 'MY', 'indonesia' => 'ID', 'philippines' => 'PH',
        'vietnam' => 'VN', 'thailand' => 'TH', 'japan' => 'JP', 'south korea' => 'KR', 'korea' => 'KR', 'china' => 'CN', 'hong kong' => 'HK',
        'taiwan' => 'TW', 'pakistan' => 'PK', 'bangladesh' => 'BD', 'sri lanka' => 'LK', 'nepal' => 'NP',
        'brazil' => 'BR', 'mexico' => 'MX', 'argentina' => 'AR', 'chile' => 'CL', 'colombia' => 'CO', 'peru' => 'PE', 'uruguay' => 'UY', 'costa rica' => 'CR',
    ];

    /** ISO code => the name Google shows for applicantLocationRequirements. */
    private const COUNTRY_NAMES = [
        'IN' => 'India', 'US' => 'United States', 'GB' => 'United Kingdom', 'CA' => 'Canada', 'DE' => 'Germany', 'FR' => 'France', 'ES' => 'Spain',
        'PT' => 'Portugal', 'IT' => 'Italy', 'NL' => 'Netherlands', 'BE' => 'Belgium', 'IE' => 'Ireland', 'CH' => 'Switzerland', 'AT' => 'Austria',
        'SE' => 'Sweden', 'NO' => 'Norway', 'DK' => 'Denmark', 'FI' => 'Finland', 'PL' => 'Poland', 'CZ' => 'Czechia', 'RO' => 'Romania',
        'HU' => 'Hungary', 'GR' => 'Greece', 'UA' => 'Ukraine', 'EE' => 'Estonia', 'LT' => 'Lithuania', 'LV' => 'Latvia', 'BG' => 'Bulgaria',
        'HR' => 'Croatia', 'RS' => 'Serbia', 'TR' => 'Türkiye', 'IL' => 'Israel', 'AE' => 'United Arab Emirates', 'SA' => 'Saudi Arabia',
        'QA' => 'Qatar', 'KW' => 'Kuwait', 'BH' => 'Bahrain', 'OM' => 'Oman', 'EG' => 'Egypt', 'ZA' => 'South Africa', 'NG' => 'Nigeria',
        'KE' => 'Kenya', 'MA' => 'Morocco', 'AU' => 'Australia', 'NZ' => 'New Zealand', 'SG' => 'Singapore', 'MY' => 'Malaysia', 'ID' => 'Indonesia',
        'PH' => 'Philippines', 'VN' => 'Vietnam', 'TH' => 'Thailand', 'JP' => 'Japan', 'KR' => 'South Korea', 'CN' => 'China', 'HK' => 'Hong Kong',
        'TW' => 'Taiwan', 'PK' => 'Pakistan', 'BD' => 'Bangladesh', 'LK' => 'Sri Lanka', 'NP' => 'Nepal', 'BR' => 'Brazil', 'MX' => 'Mexico',
        'AR' => 'Argentina', 'CL' => 'Chile', 'CO' => 'Colombia', 'PE' => 'Peru', 'UY' => 'Uruguay', 'CR' => 'Costa Rica',
    ];

    private const US_STATES = [
        'AL', 'AK', 'AZ', 'AR', 'CA', 'CO', 'CT', 'DE', 'DC', 'FL', 'GA', 'HI', 'ID', 'IL', 'IN', 'IA', 'KS', 'KY', 'LA', 'ME', 'MD', 'MA', 'MI', 'MN', 'MS',
        'MO', 'MT', 'NE', 'NV', 'NH', 'NJ', 'NM', 'NY', 'NC', 'ND', 'OH', 'OK', 'OR', 'PA', 'RI', 'SC', 'SD', 'TN', 'TX', 'UT', 'VT', 'VA', 'WA', 'WV', 'WI', 'WY',
    ];

    private const CANADIAN_PROVINCES = ['AB', 'BC', 'MB', 'NB', 'NL', 'NS', 'NT', 'NU', 'ON', 'PE', 'QC', 'SK', 'YT'];

    private const INDIAN_STATES = [
        'andhra pradesh', 'arunachal pradesh', 'assam', 'bihar', 'chhattisgarh', 'goa', 'gujarat', 'haryana', 'himachal pradesh', 'jharkhand',
        'karnataka', 'kerala', 'madhya pradesh', 'maharashtra', 'manipur', 'meghalaya', 'mizoram', 'nagaland', 'odisha', 'punjab', 'rajasthan',
        'sikkim', 'tamil nadu', 'telangana', 'tripura', 'uttar pradesh', 'uttarakhand', 'west bengal', 'delhi', 'new delhi', 'chandigarh',
        'jammu and kashmir', 'puducherry', 'ladakh',
    ];

    /** Indian cities often written without a state or country. */
    private const INDIAN_CITIES = [
        'bengaluru', 'bangalore', 'mumbai', 'pune', 'hyderabad', 'chennai', 'gurugram', 'gurgaon', 'noida', 'new delhi', 'delhi', 'kolkata',
        'ahmedabad', 'jaipur', 'kochi', 'trivandrum', 'thiruvananthapuram', 'indore', 'coimbatore', 'chandigarh', 'mohali', 'nagpur', 'vadodara', 'surat',
    ];

    /**
     * @return array{locality: ?string, region: ?string, country: ?string}
     */
    public function parse(?string $location): array
    {
        // Several locations ("Pune | Remote", "Berlin; Munich"): read the first one.
        $first = trim((string) preg_split('/\s*[|;\/]\s*|\s+or\s+/i', trim((string) $location))[0]);
        $first = trim(preg_replace('/^(remote|hybrid|on-?site)\s*[-–:(]\s*|\)$/i', '', $first));
        $parts = array_values(array_filter(array_map('trim', explode(',', $first)), fn (string $part) => $part !== ''));

        $result = ['locality' => null, 'region' => null, 'country' => null];

        if ($parts === [] || preg_match('/^(remote|anywhere|worldwide|global|global remote)$/i', $first)) {
            return $result;
        }

        $last = $parts[count($parts) - 1];
        $country = self::COUNTRIES[mb_strtolower($last)] ?? null;

        if ($country) {
            array_pop($parts);
        } elseif (in_array(strtoupper($last), self::US_STATES, true) && preg_match('/^[A-Z]{2}$/', $last) && count($parts) > 1) {
            $country = 'US';
        } elseif (in_array(strtoupper($last), self::CANADIAN_PROVINCES, true) && preg_match('/^[A-Z]{2}$/', $last) && count($parts) > 1) {
            $country = 'CA';
        } elseif (in_array(mb_strtolower($last), self::INDIAN_STATES, true) || in_array(mb_strtolower($parts[0]), self::INDIAN_CITIES, true)) {
            $country = 'IN';
        }

        $result['country'] = $country;
        $result['locality'] = $parts[0] ?? null;
        $result['region'] = count($parts) > 1 ? $parts[count($parts) - 1] : null;

        // A lone country ("India") or a work mode ("Remote") is not a locality.
        if ($result['locality'] !== null && (isset(self::COUNTRIES[mb_strtolower($result['locality'])]) || preg_match('/^(remote|hybrid|on-?site|anywhere|worldwide)$/i', $result['locality']))) {
            $result['locality'] = null;
        }

        return $result;
    }

    /**
     * Every country the text names anywhere, as display names ("Remote (US or Canada)" gives both).
     *
     * @return list<string>
     */
    public function countriesMentioned(?string $location): array
    {
        return array_map(fn (string $code) => self::COUNTRY_NAMES[$code], $this->countryCodesMentioned($location));
    }

    /**
     * ISO codes of every country the text names anywhere.
     *
     * @return list<string>
     */
    public function countryCodesMentioned(?string $location): array
    {
        // Regions whose names contain another country's name.
        $location = str_ireplace(['New South Wales', 'Northern Ireland', 'New England'], ['Australia', 'United Kingdom', 'USA'], (string) $location);
        $text = mb_strtolower($location);
        $codes = [];

        foreach (self::COUNTRIES as $name => $code) {
            $pattern = '/(?<![a-z])'.preg_quote($name, '/').'(?![a-z])/u';
            // Two-letter aliases only count in capitals, so "us" in a sentence is not the United States.
            if (mb_strlen(str_replace('.', '', $name)) <= 3) {
                $pattern = '/(?<![A-Za-z])'.preg_quote(mb_strtoupper($name), '/').'(?![A-Za-z])/u';
                $matches = preg_match($pattern, $location);
            } else {
                $matches = preg_match($pattern, $text);
            }

            if ($matches) {
                $codes[$code] = true;
            }
        }

        $parsed = $this->parse($location)['country'];
        if ($parsed) {
            $codes[$parsed] = true;
        }

        return array_keys($codes);
    }

    /**
     * The ISO code for a country's name or common alias ("Deutschland", "UK"), if it is one.
     */
    public function countryCode(string $name): ?string
    {
        return self::COUNTRIES[mb_strtolower(trim($name))] ?? null;
    }

    public function countryName(string $code): ?string
    {
        return self::COUNTRY_NAMES[$code] ?? null;
    }
}

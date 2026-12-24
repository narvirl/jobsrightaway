<?php

namespace Tests\Unit;

use App\Services\CityNames;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class CityNamesTest extends TestCase
{
    #[TestWith(['Jeddah, UAE', 'Jeddah, Saudi Arabia'])]
    #[TestWith(['Doha, United Arab Emirates', 'Doha, Qatar'])]
    #[TestWith(['Dubai, UAE', 'Dubai, UAE'])]
    #[TestWith(['Riyadh, Saudi Arabia', 'Riyadh, Saudi Arabia'])]
    public function test_gulf_cities_get_their_own_country(string $location, string $corrected): void
    {
        $this->assertSame($corrected, CityNames::correctCountry($location));
    }

    public function test_a_city_with_one_name_is_searched_as_typed(): void
    {
        $this->assertSame(['Pune'], CityNames::spellings('Pune'));
    }
}

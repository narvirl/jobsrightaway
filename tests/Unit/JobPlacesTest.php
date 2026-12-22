<?php

namespace Tests\Unit;

use App\Services\JobPlaces;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobPlacesTest extends TestCase
{
    /**
     * @param  list<string>  $places
     */
    #[DataProvider('locations')]
    public function test_it_reads_the_places_of_a_location(string $location, array $places): void
    {
        $this->assertEqualsCanonicalizing($places, app(JobPlaces::class)->placesFor($location));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function locations(): array
    {
        return [
            'city and country' => ['München, Bayern, Deutschland', ['germany', 'munich']],
            'city with its country code' => ['Berlin, DE', ['germany', 'berlin']],
            'namesake in another country' => ['Dublin, OH', ['usa']],
            'US state code' => ['Austin, TX', ['usa']],
            'Australian state named after Wales' => ['Sydney, New South Wales, Australia', ['australia']],
            'Northern Ireland is in the UK' => ['Belfast, Northern Ireland', ['uk']],
            'Hong Kong is not mainland China' => ['Hong Kong, China', ['hong-kong']],
            'word that contains a country alias' => ['Lausanne', ['switzerland']],
            'several cities' => ['Berlin; London', ['germany', 'berlin', 'uk']],
            'several countries' => ['Remote (US or Canada)', ['usa', 'canada']],
            'no place' => ['Remote', []],
            'place without a page' => ['Pune, India', []],
        ];
    }
}

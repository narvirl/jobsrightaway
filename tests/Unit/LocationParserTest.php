<?php

namespace Tests\Unit;

use App\Services\LocationParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LocationParserTest extends TestCase
{
    /**
     * @return array<string, array{?string, ?string, ?string, ?string}>
     */
    public static function locations(): array
    {
        return [
            'city, state, country' => ['Bengaluru, Karnataka, India', 'Bengaluru', 'Karnataka', 'IN'],
            'city and country' => ['Berlin, Germany', 'Berlin', null, 'DE'],
            'us state code' => ['Austin, TX', 'Austin', 'TX', 'US'],
            'canadian province' => ['Toronto, ON', 'Toronto', 'ON', 'CA'],
            'indian city alone' => ['Pune', 'Pune', null, 'IN'],
            'country alone' => ['India', null, null, 'IN'],
            'remote prefix' => ['Remote - United Kingdom', null, null, 'GB'],
            'several places' => ['London, UK | Remote', 'London', null, 'GB'],
            'unknown city' => ['Springfield', 'Springfield', null, null],
            'remote only' => ['Remote', null, null, null],
            'remote with a country' => ['Remote, India', null, null, 'IN'],
            'empty' => [null, null, null, null],
        ];
    }

    #[DataProvider('locations')]
    public function test_it_reads_only_what_the_text_says(?string $text, ?string $locality, ?string $region, ?string $country): void
    {
        $this->assertSame(['locality' => $locality, 'region' => $region, 'country' => $country], (new LocationParser)->parse($text));
    }

    public function test_it_finds_every_country_a_remote_location_mentions(): void
    {
        $parser = new LocationParser;

        $this->assertEqualsCanonicalizing(['United States', 'Canada'], $parser->countriesMentioned('Remote (US or Canada)'));
        $this->assertSame(['India'], $parser->countriesMentioned('Remote, India'));
        $this->assertSame([], $parser->countriesMentioned('Remote - anywhere'));
        $this->assertSame([], $parser->countriesMentioned('remote, work with us'));
        $this->assertSame([], $parser->countriesMentioned('Remote - Latin America'));
    }
}

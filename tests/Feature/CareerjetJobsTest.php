<?php

namespace Tests\Feature;

use App\Services\CareerjetJobs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CareerjetJobsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.careerjet.key' => 'cj-key', 'services.jooble.key' => null]);
    }

    public function test_homepage_shows_gulf_jobs_from_careerjet_for_the_visitor(): void
    {
        Http::fake(['search.api.careerjet.net/*' => Http::response($this->careerjetResponse())]);

        $this->withHeader('User-Agent', 'TestBrowser/1.0')
            ->get('/')
            ->assertOk()
            ->assertSee('Sponsored · via Careerjet')
            ->assertSee('Jobs by Careerjet')
            ->assertSee('href="https://www.careerjet.com"', false)
            ->assertSee('Flutter Developer')
            ->assertSee('href="https://jobviewtrack.com/abc"', false)
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertDontSee('javascript:alert', false);

        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://search.api.careerjet.net/v4/query')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('cj-key:'))
            && $request['locale_code'] === 'en_AE'
            && $request['keywords'] === 'software developer'
            && $request['user_ip'] === '127.0.0.1'
            && $request['user_agent'] === 'TestBrowser/1.0');
    }

    public function test_job_search_passes_keyword_and_location_and_picks_the_gulf_site(): void
    {
        Http::fake(['search.api.careerjet.net/*' => Http::response($this->careerjetResponse())]);

        $this->get('/jobs?q=Flutter&location=Doha')->assertOk()->assertSee('Flutter Developer');

        Http::assertSent(fn (Request $request) => $request['keywords'] === 'flutter'
            && $request['location'] === 'doha'
            && $request['locale_code'] === 'en_QA');
    }

    public function test_the_searched_place_picks_the_careerjet_country_site(): void
    {
        $careerjet = app(CareerjetJobs::class);

        $this->assertSame('en_GB', $careerjet->localeFor('London'));
        $this->assertSame('uk_UA', $careerjet->localeFor('Kyiv, Ukraine'));
        $this->assertSame('de_DE', $careerjet->localeFor('berlin'));
        $this->assertSame('pt_BR', $careerjet->localeFor('São Paulo'));
        $this->assertSame('en_US', $careerjet->localeFor('Austin, TX, USA'));
        $this->assertSame('en_IN', $careerjet->localeFor('Remote'));
    }

    public function test_results_are_cached_per_search(): void
    {
        Http::fake(['search.api.careerjet.net/*' => Http::response($this->careerjetResponse())]);
        $careerjet = app(CareerjetJobs::class);

        $careerjet->search('flutter', 'pune', '1.2.3.4', 'Browser');
        $careerjet->search('Flutter', 'Pune', '5.6.7.8', 'Browser');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request['locale_code'] === 'en_IN');
    }

    public function test_nothing_is_shown_without_an_api_key_or_when_careerjet_fails(): void
    {
        Http::fake(['search.api.careerjet.net/*' => Http::response('error', 500)]);

        $this->get('/')->assertOk()->assertDontSee('via Careerjet');

        config(['services.careerjet.key' => null]);
        $this->assertSame([], app(CareerjetJobs::class)->search('flutter', 'pune', '1.2.3.4', 'Browser'));
        Http::assertSentCount(1);
    }

    /**
     * @return array{type: string, hits: int, jobs: list<array<string, string>>}
     */
    private function careerjetResponse(): array
    {
        return [
            'type' => 'JOBS',
            'hits' => 2,
            'jobs' => [
                ['title' => '<b>Flutter</b> Developer', 'company' => 'Acme', 'locations' => 'Dubai', 'salary' => '', 'description' => 'Build apps', 'url' => 'https://jobviewtrack.com/abc'],
                ['title' => 'Bad link', 'company' => 'Evil', 'locations' => '', 'salary' => '', 'description' => '', 'url' => 'javascript:alert(1)'],
            ],
        ];
    }
}

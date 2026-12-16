<?php

namespace Tests\Feature;

use App\Services\JoobleJobs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JoobleJobsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.jooble.key' => 'test-key',
            'services.jooble.host' => 'in.jooble.org',
            'services.jooble.daily_limit' => 2,
        ]);
    }

    public function test_homepage_shows_sponsored_jobs_from_jooble(): void
    {
        Http::fake(['in.jooble.org/*' => Http::response($this->joobleResponse())]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Sponsored · via Jooble')
            ->assertSee('Jobs by Jooble')
            ->assertSee('href="https://jooble.org"', false)
            ->assertSee('Flutter Developer')
            ->assertSee('href="https://in.jooble.org/desc/123"', false)
            ->assertSee('rel="sponsored nofollow noopener"', false)
            ->assertDontSee('javascript:alert', false);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://in.jooble.org/api/test-key'
            && $request['keywords'] === 'software developer'
            && $request['location'] === 'india');
    }

    public function test_job_search_passes_the_keyword_and_location_to_jooble(): void
    {
        Http::fake(['in.jooble.org/*' => Http::response($this->joobleResponse())]);

        $this->get('/jobs?q=Flutter&location=Pune')->assertOk()->assertSee('Flutter Developer');

        Http::assertSent(fn (Request $request) => $request['keywords'] === 'flutter' && $request['location'] === 'pune');
    }

    public function test_results_are_cached_and_daily_calls_are_capped(): void
    {
        Http::fake(['in.jooble.org/*' => Http::response($this->joobleResponse())]);
        $jooble = app(JoobleJobs::class);

        $jooble->search('flutter', 'pune');
        $jooble->search('Flutter', 'Pune');
        $jooble->search('laravel', 'pune');
        $this->assertSame([], $jooble->search('react', 'pune'));

        Http::assertSentCount(2);
    }

    public function test_nothing_is_shown_without_an_api_key_or_when_jooble_fails(): void
    {
        Http::fake(['in.jooble.org/*' => Http::response('error', 500)]);

        $this->get('/')->assertOk()->assertDontSee('via Jooble');

        $this->get('/')->assertOk();
        Http::assertSentCount(1);

        config(['services.jooble.key' => null]);
        $this->assertSame([], app(JoobleJobs::class)->search());
        Http::assertSentCount(1);
    }

    /**
     * @return array{totalCount: int, jobs: list<array<string, string>>}
     */
    private function joobleResponse(): array
    {
        return [
            'totalCount' => 2,
            'jobs' => [
                ['title' => '<b>Flutter</b> Developer', 'company' => 'Acme', 'location' => 'Pune', 'salary' => '', 'snippet' => 'Build apps', 'link' => 'https://in.jooble.org/desc/123'],
                ['title' => 'Bad link', 'company' => 'Evil', 'location' => '', 'salary' => '', 'snippet' => '', 'link' => 'javascript:alert(1)'],
            ],
        ];
    }
}

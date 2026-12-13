<?php

namespace Tests\Feature;

use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_ads_txt_lists_the_adsense_publisher(): void
    {
        config(['ads.adsense_client' => 'ca-pub-1234567890', 'ads.ads_txt_extra' => ['example.com, 99, RESELLER']]);

        $this->get('/ads.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('google.com, pub-1234567890, DIRECT, f08c47fec0942fa0')
            ->assertSee('example.com, 99, RESELLER');
    }

    public function test_ads_txt_is_exactly_the_adsense_line_by_default(): void
    {
        $this->assertSame('ca-pub-7926434715395641', config('ads.adsense_client'));

        $response = $this->get('/ads.txt')->assertOk();

        $this->assertSame("google.com, pub-7926434715395641, DIRECT, f08c47fec0942fa0\n", $response->getContent());
    }

    public function test_homepage_renders_adsense_units_when_client_and_slots_are_configured(): void
    {
        config([
            'ads.adsense_client' => 'ca-pub-1234567890',
            'ads.slots.leaderboard.id' => '1111111111',
            'ads.slots.footer.id' => '2222222222',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="google-adsense-account" content="ca-pub-1234567890">', false)
            ->assertSee('adsbygoogle.js?client=ca-pub-1234567890', false)
            ->assertSee('data-ad-slot="1111111111"', false)
            ->assertSee('data-ad-slot="2222222222"', false);
    }

    public function test_one_default_slot_fills_every_homepage_placement(): void
    {
        config(['ads.adsense_client' => 'ca-pub-1234567890', 'ads.default_slot' => '3333333333']);
        JobListing::factory()->count(9)->create(['posted_at' => now()]);

        $response = $this->get('/')->assertOk();

        $this->assertSame(4, substr_count($response->getContent(), 'data-ad-slot="3333333333"'));
        $response->assertDontSee('data-ad-format="fluid"', false);
    }

    public function test_production_without_slot_ids_leaves_placements_to_auto_ads(): void
    {
        config([
            'ads.adsense_client' => 'ca-pub-1234567890',
            'ads.default_slot' => null,
            'ads.show_placeholders' => true,
        ]);
        $this->app['env'] = 'production';

        $this->get('/')
            ->assertOk()
            ->assertSee('adsbygoogle.js?client=ca-pub-1234567890', false)
            ->assertDontSee('data-ad=', false)
            ->assertDontSee('ad-slot-placeholder', false)
            ->assertDontSee('<ins class="adsbygoogle', false);
    }

    public function test_homepage_renders_no_ad_markup_without_an_adsense_client(): void
    {
        config(['ads.adsense_client' => null, 'ads.show_placeholders' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('adsbygoogle', false)
            ->assertDontSee('google-adsense-account', false);
    }

    public function test_robots_txt_blocks_everything_outside_production_and_points_at_the_sitemap(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /')->assertSee('Sitemap: '.route('sitemap'));

        $this->app['env'] = 'production';
        $this->get('/robots.txt')->assertSee('Allow: /')->assertSee('Disallow: /profile/');
    }

    public function test_sitemaps_list_active_jobs_only(): void
    {
        $active = JobListing::factory()->create();
        $expired = JobListing::factory()->inactive()->create();

        $this->get('/sitemap.xml')->assertOk()->assertSee(route('sitemap.jobs', 1), false)->assertSee(route('sitemap.pages'), false);
        $this->get('/sitemaps/jobs-1.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('jobs.show', $active), false)
            ->assertDontSee(route('jobs.show', $expired), false);
        $this->get('/sitemaps/pages.xml')->assertOk()->assertSee(route('jobs.index'), false);
        $this->get('/sitemaps/jobs-9.xml')->assertNotFound();
    }

    public function test_landing_pages_are_indexed_and_filter_combinations_are_not(): void
    {
        $this->get('/jobs?category=data')
            ->assertSee('<meta name="robots" content="index', false)
            ->assertSee('<link rel="canonical" href="'.e(route('jobs.index', ['category' => 'data'])).'"', false);

        $this->get('/jobs?category=data&mode[]=remote&q=python')
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee('<link rel="canonical" href="'.route('jobs.index').'"', false);

        $this->get(route('profile.step', 1))->assertSee('noindex, nofollow', false);
    }

    public function test_job_page_has_job_posting_structured_data(): void
    {
        $job = JobListing::factory()->create();

        $this->get(route('jobs.show', $job))
            ->assertSee('"@type":"JobPosting"', false)
            ->assertSee('"validThrough"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }
}

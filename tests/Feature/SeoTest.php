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

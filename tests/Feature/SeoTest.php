<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Models\Skill;
use App\Services\HelpCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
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
        JobListing::factory()->count(3)->create(['category' => 'data']);

        $this->get('/jobs?category=data')->assertStatus(301)->assertRedirect(route('landing', 'data-jobs'));
        $this->get('/jobs?category=data&sort=newest&page=2')->assertRedirect(route('landing', ['landing' => 'data-jobs', 'sort' => 'newest', 'page' => 2]));

        $this->get(route('landing', 'data-jobs'))
            ->assertSee('<meta name="robots" content="index', false)
            ->assertSee('<link rel="canonical" href="'.route('landing', 'data-jobs').'"', false);

        $rust = Skill::create(['name' => 'Rust', 'slug' => 'rust']);
        JobListing::factory()->count(3)->create()->each(fn (JobListing $job) => $job->skills()->attach($rust));

        $this->get('/jobs?skills[]=rust')
            ->assertOk()
            ->assertSee('<meta name="robots" content="index', false);

        $this->get('/jobs?category=data&mode[]=remote&q=python')
            ->assertSee('<meta name="robots" content="noindex, follow"', false)
            ->assertSee('<link rel="canonical" href="'.route('jobs.index').'"', false);

        $this->get(route('profile.step', 1))->assertSee('noindex, nofollow', false);
    }

    public function test_company_pages_are_indexed_once_they_have_enough_jobs(): void
    {
        JobListing::factory()->count(10)->create(['company' => 'Acme']);
        JobListing::factory()->count(9)->create(['company' => 'Tiny Co']);

        $this->get(route('jobs.index', ['company' => 'Acme']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index', false)
            ->assertSee('<link rel="canonical" href="'.e(route('jobs.index', ['company' => 'Acme'])).'"', false)
            ->assertSee('<title>Jobs at Acme', false);

        $this->get(route('jobs.index', ['company' => 'Tiny Co']))
            ->assertSee('<meta name="robots" content="noindex, follow"', false);

        $this->get('/sitemaps/pages.xml')
            ->assertSee(e(route('jobs.index', ['company' => 'Acme'])), false)
            ->assertDontSee('Tiny', false);
    }

    public function test_near_empty_skill_searches_stay_out_of_the_index_and_the_sitemap(): void
    {
        $go = Skill::create(['name' => 'Elixir', 'slug' => 'elixir']);
        JobListing::factory()->create()->skills()->attach($go);

        $this->get('/jobs?skills[]=elixir')->assertSee('<meta name="robots" content="noindex, follow"', false);
        $this->get('/sitemaps/pages.xml')->assertDontSee('elixir', false);
    }

    public function test_paginated_listings_get_their_own_canonical_and_title(): void
    {
        JobListing::factory()->count(45)->create(['company' => 'Acme']);

        $this->get(route('jobs.index', ['page' => 2]))
            ->assertSee('<link rel="canonical" href="'.e(route('jobs.index', ['page' => 2])).'"', false)
            ->assertSee('<title>Page 2: ', false);

        $this->get(route('companies.index', ['page' => 1]))
            ->assertSee('<link rel="canonical" href="'.route('companies.index').'"', false);
    }

    public function test_same_title_jobs_at_one_company_get_different_page_titles(): void
    {
        $pune = JobListing::factory()->create(['company' => 'Acme', 'title' => 'QA Engineer', 'location' => 'Pune']);
        JobListing::factory()->create(['company' => 'Acme', 'title' => 'QA Engineer', 'location' => 'Delhi']);
        $solo = JobListing::factory()->create(['company' => 'Acme', 'title' => 'Designer', 'location' => 'Pune']);

        $this->assertSame('QA Engineer (Pune) at Acme', $pune->pageTitle());
        $this->assertSame('Designer at Acme', $solo->pageTitle());
    }

    public function test_job_page_does_not_send_crawlers_to_the_noindex_apply_steps(): void
    {
        $job = JobListing::factory()->create();

        $this->get(route('jobs.show', $job))
            ->assertSee('href="'.route('jobs.insights', $job).'" rel="nofollow"', false);
    }

    public function test_job_page_has_job_posting_structured_data(): void
    {
        $job = JobListing::factory()->create(['work_mode' => WorkMode::Onsite]);

        $this->get(route('jobs.show', $job))
            ->assertSee('"@type":"JobPosting"', false)
            ->assertSee('"validThrough"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_robots_txt_welcomes_search_and_ai_crawlers_and_blocks_private_paths(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('/robots.txt')->assertOk();

        foreach (['Googlebot', 'Bingbot', 'OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'ClaudeBot', 'Google-Extended'] as $agent) {
            $response->assertSee("User-agent: {$agent}");
        }

        foreach (['/admin', '/account', '/login', '/register', '/search/', '/*?q='] as $path) {
            $response->assertSee("Disallow: {$path}");
        }

        $response->assertDontSee('Disallow: /help');
        $response->assertDontSee('page=');
    }

    public function test_every_public_page_has_one_h1_and_complete_share_tags(): void
    {
        $job = JobListing::factory()->create();

        $pages = [
            route('home'), route('jobs.index'), route('landing', 'data-jobs'), route('landing', 'remote-flutter-jobs'), route('jobs.show', $job),
            route('companies.index'), route('about'), route('trends'), route('contact'), route('privacy'), route('terms'), route('employer.create'),
            route('help.index'), route('help.show', 'how-to-apply-for-a-job'), route('help.show', 'tech-jobs-in-germany-for-foreigners'),
        ];

        foreach ($pages as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertSame(1, substr_count($html, '<h1'), "{$url} should have exactly one H1");
            $this->assertMatchesRegularExpression('/<html lang="en">/', $html);
            $this->assertMatchesRegularExpression('/<link rel="canonical" href="[^"]+">/', $html);
            $this->assertStringContainsString('<meta property="og:image" content="'.asset('images/og-default.png').'">', $html);
            $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);

            preg_match('/<title>(.*?)<\/title>/s', $html, $title);
            preg_match('/<meta name="description" content="([^"]*)">/', $html, $description);
            $this->assertLessThanOrEqual(60, mb_strlen(html_entity_decode($title[1])), "{$url} title is too long");
            $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($description[1])), "{$url} description is too long");
        }
    }

    public function test_every_page_carries_organization_and_website_schema(): void
    {
        $this->get(route('about'))
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"alternateName":"Jobs Right Away"', false)
            ->assertSee('"sameAs":["https://www.linkedin.com/company/jobs-right-away/"]', false)
            ->assertSee('"email":"support@jobsrightaway.com"', false)
            ->assertDontSee('aggregateRating', false);
    }

    public function test_help_articles_answer_the_question_first_and_mark_up_their_faq(): void
    {
        foreach (app(HelpCenter::class)->all() as $article) {
            $words = str_word_count(str_replace('’', "'", $article['answer']));
            $this->assertGreaterThanOrEqual(40, $words, "{$article['slug']} answer is too short");
            $this->assertLessThanOrEqual(60, $words, "{$article['slug']} answer is too long");

            $response = $this->get(route('help.show', $article['slug']))->assertOk();
            $response->assertSee('<h1 class="mt-3 text-4xl font-extrabold">'.e($article['question']).'</h1>', false)
                ->assertSee('"@type":"Article"', false)
                ->assertSee('"@type":"FAQPage"', false)
                ->assertSee('"@type":"BreadcrumbList"', false)
                ->assertSee(e($article['faqs'][0]['question']), false)
                ->assertSee('datetime="'.$article['updated'].'"', false);
        }

        $this->get('/help')->assertOk()->assertSee(route('help.show', 'post-a-job-for-free'), false);
        $this->get('/help/not-an-article')->assertNotFound();
        $this->get('/')->assertSee(route('help.show', 'how-job-alerts-work'), false);
    }

    public function test_pages_sitemap_lists_help_articles_with_a_lastmod(): void
    {
        JobListing::factory()->create();

        $xml = $this->get('/sitemaps/pages.xml')->assertOk()->getContent();

        $this->assertStringContainsString('<loc>'.route('help.show', 'is-jobsrightaway-free').'</loc>', $xml);
        $this->assertSame(substr_count($xml, '<url>'), substr_count($xml, '<lastmod>'));
    }

    public function test_llms_txt_links_key_pages_and_help_articles(): void
    {
        $response = $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $body = $response->getContent();

        $this->assertStringStartsWith('# JobsRightAway', $body);
        $this->assertStringContainsString('[Remote jobs]('.route('landing', 'remote-jobs').')', $body);
        $this->assertStringContainsString('('.route('help.show', 'find-remote-jobs-from-india').')', $body);
        $this->assertLessThan(150, substr_count($body, "\n"));
    }

    public function test_indexnow_key_file_is_served(): void
    {
        $key = config('seo.indexnow.key');

        $this->get("/{$key}.txt")->assertOk()->assertSee($key);
    }

    public function test_indexnow_command_submits_changed_job_urls(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
        $job = JobListing::factory()->create();
        $pending = JobListing::factory()->create(['review_status' => ReviewStatus::Pending, 'is_active' => false]);

        $this->artisan('seo:indexnow', ['--force' => true])->assertSuccessful();

        Http::assertSent(fn (Request $request) => $request['key'] === config('seo.indexnow.key')
            && $request['keyLocation'] === route('indexnow.key')
            && in_array(route('jobs.show', $job), $request['urlList'], true)
            && ! in_array(route('jobs.show', $pending), $request['urlList'], true));
    }

    public function test_indexnow_command_does_nothing_outside_production(): void
    {
        Http::fake();

        $this->artisan('seo:indexnow')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_indexnow_command_explains_a_rejection(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('UserForbiddedToAccessSite', 403)]);
        JobListing::factory()->create();

        $this->artisan('seo:indexnow', ['--force' => true])
            ->expectsOutputToContain('HTTP 403')
            ->expectsOutputToContain('keyLocation '.route('indexnow.key'))
            ->expectsOutputToContain('UserForbiddedToAccessSite')
            ->assertFailed();
    }

    public function test_indexnow_key_is_also_a_static_file(): void
    {
        $key = config('seo.indexnow.key');

        $this->assertSame($key, file_get_contents(public_path("{$key}.txt")));
    }
}

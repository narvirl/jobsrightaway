<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Services\HelpCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdsterraAdsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ads.adsense_client' => 'ca-pub-1234567890',
            'ads.default_slot' => '3333333333',
            'ads.provider' => 'adsterra',
            'ads.adsterra.script_url' => 'https://ads.example.com/22/{key}',
            'ads.adsterra.keys' => ['728x90' => null, '468x60' => null, '320x50' => null, '300x250' => 'key300', '160x600' => null, '160x300' => null],
        ]);
    }

    public function test_adsterra_frames_replace_adsense_units_while_the_adsense_script_stays_for_review(): void
    {
        JobListing::factory()->count(9)->create(['posted_at' => now()]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="google-adsense-account" content="ca-pub-1234567890">', false)
            ->assertSee('adsbygoogle.js?client=ca-pub-1234567890', false)
            ->assertSee('data-ad-frame="'.route('ads.frame', '300x250').'"', false)
            ->assertDontSee('<ins class="adsbygoogle', false);
    }

    public function test_each_screen_width_uses_the_first_size_that_has_a_key(): void
    {
        config(['ads.adsterra.keys.728x90' => 'key728', 'ads.adsterra.keys.320x50' => 'key320']);

        $content = $this->get(route('about'))->assertOk()->getContent();

        $this->assertStringContainsString('data-ad-frame="'.route('ads.frame', '728x90').'"', $content);
        $this->assertStringContainsString('data-ad-frame="'.route('ads.frame', '320x50').'"', $content);
        $this->assertStringContainsString('hidden md:flex', $content);
        $this->assertStringContainsString('flex md:hidden', $content);
    }

    public function test_frame_serves_the_banner_code_for_a_configured_size(): void
    {
        $this->get(route('ads.frame', '300x250'))
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee("'key': 'key300'", false)
            ->assertSee("'width': 300", false)
            ->assertSee("'height': 250", false)
            ->assertSee('<script data-cfasync="false" src="https://ads.example.com/22/key300"></script>', false);
    }

    public function test_frame_is_not_found_for_a_size_without_a_key_or_when_adsense_is_the_provider(): void
    {
        $this->get(route('ads.frame', '728x90'))->assertNotFound();

        config(['ads.provider' => 'adsense']);

        $this->get(route('ads.frame', '300x250'))->assertNotFound();
    }

    public function test_frame_requests_do_not_count_as_site_visitors(): void
    {
        $this->get(route('ads.frame', '300x250'))->assertOk()->assertCookieMissing('jra_visitor');
    }

    public function test_phones_get_a_closable_sticky_banner_when_a_320x50_key_is_set(): void
    {
        $this->get(route('about'))->assertOk()->assertDontSee('id="ad-anchor"', false);

        config(['ads.adsterra.keys.320x50' => 'key320']);

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('id="ad-anchor"', false)
            ->assertSee('data-ad-close="#ad-anchor"', false)
            ->assertSee('data-ad-frame="'.route('ads.frame', '320x50').'"', false);
    }

    public function test_help_articles_show_ads(): void
    {
        $slug = collect(app(HelpCenter::class)->all())->first()['slug'];

        $this->get(route('help.show', $slug))
            ->assertOk()
            ->assertSee('data-ad="in-article"', false)
            ->assertSee('data-ad="native"', false);
    }

    public function test_native_banner_shows_once_per_page_under_the_job_description(): void
    {
        config(['ads.adsterra.native' => ['key' => 'native1', 'script_url' => 'https://ads.example.com/21/{key}']]);
        $job = JobListing::factory()->create(['posted_at' => now()]);

        $content = $this->get(route('jobs.show', $job))->assertOk()->getContent();

        $this->assertSame(1, substr_count($content, '<div id="container-native1"'));
        $this->assertStringContainsString('ads.example.com\\/21\\/native1', $content);

        JobListing::factory()->count(3)->create(['posted_at' => now()]);
        $jobs = $this->get(route('jobs.index'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($jobs, '<div id="container-native1"'));

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($home, '<div id="container-native1"'));
    }

    public function test_native_banner_sits_above_the_job_description(): void
    {
        config(['ads.adsterra.native' => ['key' => 'native1', 'script_url' => 'https://ads.example.com/21/{key}']]);
        $job = JobListing::factory()->create(['posted_at' => now()]);

        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSeeInOrder(['<h1', 'id="container-native1"', 'id="about-role"'], false);
    }

    public function test_apply_links_carry_the_apply_ad_only_when_a_direct_link_is_set(): void
    {
        $job = JobListing::factory()->create(['posted_at' => now()]);
        config(['ads.adsterra.apply_link' => null]);

        $this->get(route('jobs.insights', $job))->assertOk()->assertDontSee('name="apply-ad"', false);

        config(['ads.adsterra.apply_link' => 'https://ads.example.com/direct']);

        $this->get(route('jobs.insights', $job))
            ->assertOk()
            ->assertSee('<meta name="apply-ad" content="https://ads.example.com/direct">', false)
            ->assertSee('data-apply-ad', false);
    }
}

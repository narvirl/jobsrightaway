<?php

namespace Tests\Feature;

use App\Enums\JobCategory;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Models\Skill;
use App\Models\User;
use App\Services\HelpCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * What keeps the site clear of "low value content": thin pages stay out of search engines
 * and carry no ads, and the original pages (guides, hiring trends) are easy to reach.
 */
class ContentQualityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ads.adsense_client' => 'ca-pub-1234567890', 'ads.default_slot' => '3333333333']);
    }

    public function test_job_page_with_a_full_description_is_indexed_and_carries_ads(): void
    {
        $job = JobListing::factory()->create();

        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index', false)
            ->assertSee('adsbygoogle.js', false)
            ->assertSee('data-ad="in-article"', false);
    }

    public function test_job_page_with_only_a_teaser_is_noindex_and_has_no_ads(): void
    {
        $job = JobListing::factory()->teaserOnly()->create();
        JobListing::factory()->count(5)->create(['category' => $job->category]);

        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('google-adsense-account', false)
            ->assertDontSee('adsbygoogle', false)
            ->assertDontSee('data-ad=', false);
    }

    public function test_description_length_counts_characters_not_bytes(): void
    {
        $length = JobListing::MIN_FULL_DESCRIPTION_LENGTH;
        $enough = JobListing::factory()->create(['description' => str_repeat('ü', $length)]);
        $short = JobListing::factory()->create(['description' => str_repeat('ü', $length - 1)]);
        $empty = JobListing::factory()->create(['description' => null]);

        $this->assertTrue($enough->hasFullDescription());
        $this->assertFalse($short->hasFullDescription());
        $this->assertFalse($empty->hasFullDescription());
        $this->assertSame([$enough->id], JobListing::query()->withFullDescription()->pluck('id')->all());
    }

    public function test_job_sitemap_leaves_out_teasers_and_copies(): void
    {
        $same = ['company' => 'Acme', 'title' => 'QA Engineer', 'location' => 'Pune'];
        $first = JobListing::factory()->create($same);
        $copy = JobListing::factory()->create($same);
        $otherCity = JobListing::factory()->create([...$same, 'location' => 'Delhi']);
        $teaser = JobListing::factory()->teaserOnly()->create();

        $this->get('/sitemaps/jobs-1.xml')
            ->assertOk()
            ->assertSee(route('jobs.show', $first).'<', false)
            ->assertSee(route('jobs.show', $otherCity).'<', false)
            ->assertDontSee(route('jobs.show', $copy).'<', false)
            ->assertDontSee(route('jobs.show', $teaser).'<', false);
    }

    public function test_copies_of_a_job_point_search_engines_at_the_first_live_one(): void
    {
        $same = ['company' => 'Acme', 'title' => 'QA Engineer', 'location' => null];
        $closed = JobListing::factory()->inactive()->create($same);
        $first = JobListing::factory()->create($same);
        $copy = JobListing::factory()->create($same);

        foreach ([$first, $copy] as $job) {
            $this->get(route('jobs.show', $job))
                ->assertSee('<link rel="canonical" href="'.route('jobs.show', $first).'">', false);
        }

        $this->assertNotSame($closed->id, $copy->firstCopy()->id);
    }

    public function test_indexnow_leaves_out_live_teasers_but_reports_closed_jobs(): void
    {
        Http::fake(['api.indexnow.org/*' => Http::response('', 202)]);
        $teaser = JobListing::factory()->teaserOnly()->create();
        $closedTeaser = JobListing::factory()->teaserOnly()->inactive()->create();
        $detailed = JobListing::factory()->create();

        $this->artisan('seo:indexnow', ['--force' => true])->assertSuccessful();
        $this->artisan('seo:indexnow', ['--force' => true, '--all' => true])->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => in_array(route('jobs.show', $detailed), $request['urlList'], true)
            && in_array(route('jobs.show', $closedTeaser), $request['urlList'], true));
        Http::assertNotSent(fn (Request $request) => in_array(route('jobs.show', $teaser), $request['urlList'], true));
    }

    public function test_apply_steps_forms_and_account_pages_have_no_ads(): void
    {
        $job = JobListing::factory()->create();

        foreach ([route('jobs.insights', $job), route('profile.step', 1), route('login'), route('register')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('adsbygoogle', false)->assertDontSee('data-ad=', false);
        }

        $this->actingAs(User::factory()->create());

        foreach ([route('account.dashboard'), route('account.saved')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('adsbygoogle', false)->assertDontSee('data-ad=', false);
        }
    }

    public function test_career_guides_are_linked_from_home_and_help_and_have_real_length(): void
    {
        $guides = app(HelpCenter::class)->byTopic(HelpCenter::TOPIC_CAREER);
        $this->assertNotEmpty($guides);

        $help = $this->get(route('help.index'))->assertOk();
        $this->get('/')->assertSee(route('help.show', array_key_first($guides)), false);

        foreach ($guides as $slug => $guide) {
            $help->assertSee(route('help.show', $slug), false);
            $this->get(route('help.show', $slug))->assertOk();
            $this->assertGreaterThan(400, str_word_count(strip_tags(view("help.articles.{$slug}")->render())), "{$slug} is too short");
        }
    }

    public function test_hiring_trends_page_counts_live_jobs(): void
    {
        $python = Skill::create(['name' => 'Python', 'slug' => 'python']);
        JobListing::factory()->count(15)->create(['category' => JobCategory::Data, 'work_mode' => WorkMode::Remote, 'salary' => '₹20-30 LPA'])
            ->each(fn (JobListing $job) => $job->skills()->attach($python));
        JobListing::factory()->count(5)->create(['category' => JobCategory::Data, 'work_mode' => WorkMode::Onsite]);
        JobListing::factory()->count(3)->create(['category' => JobCategory::Design, 'work_mode' => WorkMode::Onsite]);
        JobListing::factory()->inactive()->create(['category' => JobCategory::Data]);

        $this->get(route('trends'))
            ->assertOk()
            ->assertViewHas('trends', function (array $trends) {
                $this->assertSame(23, $trends['jobs']);
                $this->assertSame(65, $trends['remote_share']);
                $this->assertSame([['category' => 'data', 'jobs' => 20, 'remote' => 75, 'salary' => 75, 'entry' => 0, 'senior' => 0]], $trends['fields']);
                $this->assertSame([['name' => 'Python', 'share' => 75]], $trends['field_skills']['data']);

                return true;
            })
            ->assertSee('How we count');
    }

    public function test_hiring_trends_page_works_without_jobs(): void
    {
        $this->get(route('trends'))->assertOk()->assertSee('How we count');
    }
}

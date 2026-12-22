<?php

namespace Tests\Feature;

use App\Enums\JobCategory;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Models\Skill;
use App\Services\LandingPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_matching_jobs_with_live_facts_faq_and_schema(): void
    {
        $flutter = Skill::create(['name' => 'Flutter', 'slug' => 'flutter']);
        foreach (['Acme', 'Acme', 'Globex'] as $company) {
            JobListing::factory()->create(['company' => $company, 'work_mode' => WorkMode::Remote, 'title' => "Flutter Dev at {$company}"])->skills()->attach($flutter);
        }
        JobListing::factory()->create(['title' => 'Onsite Flutter Dev', 'work_mode' => WorkMode::Onsite])->skills()->attach($flutter);

        $this->get('/remote-flutter-jobs')
            ->assertOk()
            ->assertSee('<h1 class="text-4xl font-extrabold sm:text-5xl">Remote Flutter developer jobs</h1>', false)
            ->assertSee('3 remote Flutter developer jobs are open right now at 2 companies.')
            ->assertSee('Flutter Dev at Globex')
            ->assertDontSee('Onsite Flutter Dev')
            ->assertSee('How many remote Flutter developer jobs are open right now?')
            ->assertSee('include Acme and Globex')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('<meta name="robots" content="index', false)
            ->assertSee('<link rel="canonical" href="'.route('landing', 'remote-flutter-jobs').'"', false)
            ->assertSee('href="'.e(route('jobs.index', ['mode' => [], 'skills' => ['flutter']])).'"', false);
    }

    public function test_thin_landing_pages_are_not_indexed_or_listed(): void
    {
        JobListing::factory()->create(['category' => JobCategory::Security]);

        $this->get('/cyber-security-jobs')->assertOk()->assertSee('<meta name="robots" content="noindex, follow"', false);
        $this->get('/sitemaps/pages.xml')->assertDontSee(route('landing', 'cyber-security-jobs'), false);
    }

    public function test_indexable_landing_pages_are_in_the_sitemap_and_llms_txt(): void
    {
        JobListing::factory()->count(3)->create(['category' => JobCategory::Ai, 'is_india' => true]);

        $this->get('/sitemaps/pages.xml')->assertSee('<loc>'.route('landing', 'ai-jobs-in-india').'</loc>', false);
        $this->get('/llms.txt')->assertSee('[AI and machine learning jobs in India]('.route('landing', 'ai-jobs-in-india').'): 3 live', false);
    }

    public function test_unknown_slugs_are_not_landing_pages(): void
    {
        $this->get('/underwater-basket-jobs')->assertNotFound();
    }

    public function test_job_page_links_to_its_landing_pages(): void
    {
        JobListing::factory()->count(3)->create(['category' => JobCategory::Ai, 'work_mode' => WorkMode::Remote]);
        $job = JobListing::factory()->create(['category' => JobCategory::Ai, 'work_mode' => WorkMode::Remote]);

        $this->get(route('jobs.show', $job))
            ->assertSee('href="'.route('landing', 'ai-jobs').'"', false)
            ->assertSee('href="'.route('landing', 'remote-ai-jobs').'"', false);
    }

    public function test_qa_and_testing_jobs_have_their_own_landing_pages(): void
    {
        JobListing::factory()->count(3)->create(['category' => JobCategory::Qa, 'work_mode' => WorkMode::Remote, 'is_india' => true]);

        $this->get('/qa-testing-jobs')->assertOk()->assertSee('QA and software testing jobs');
        $this->get('/remote-qa-testing-jobs')->assertOk()->assertSee('Remote QA and software testing jobs');
        $this->get('/qa-testing-jobs-in-india')->assertOk()->assertSee('QA and software testing jobs in India');
        $this->get('/selenium-jobs')->assertOk()->assertSee('Selenium testing jobs');
    }

    public function test_every_landing_page_has_a_unique_url_and_heading(): void
    {
        $pages = app(LandingPages::class)->all();

        $this->assertCount(count($pages), array_unique(array_column($pages, 'h1')));
        $this->assertContains('remote-flutter-jobs', array_keys($pages));
        $this->assertContains('software-engineering-jobs-in-india', array_keys($pages));
    }

    public function test_country_page_includes_jobs_that_only_name_a_city(): void
    {
        foreach (['Berlin, Germany' => 'Role One', 'Hamburg' => 'Role Two', 'Berlin, DE' => 'Role Three', 'Remote - Germany' => 'Role Four'] as $location => $title) {
            JobListing::factory()->create(['location' => $location, 'title' => $title]);
        }
        JobListing::factory()->create(['location' => 'Berlin, NJ', 'title' => 'New Jersey Role']);
        JobListing::factory()->create(['location' => 'Pune, India', 'title' => 'Pune Role']);

        $this->get('/jobs-in-germany')
            ->assertOk()
            ->assertSee('Tech jobs in Germany</h1>', false)
            ->assertSee('4 tech jobs in Germany are open right now')
            ->assertSee('Role Four')
            ->assertSee('Role Two')
            ->assertSee('Role Three')
            ->assertDontSee('New Jersey Role')
            ->assertDontSee('Pune Role')
            ->assertSee('<meta name="robots" content="index', false)
            ->assertSee('<link rel="canonical" href="'.route('landing', 'jobs-in-germany').'"', false);

        $this->get('/jobs-in-berlin')->assertSee('Role One')->assertSee('Role Three')->assertDontSee('Role Two');
    }

    public function test_country_searches_move_to_the_country_page(): void
    {
        $this->get('/jobs?location=germany')->assertRedirect(route('landing', 'jobs-in-germany'))->assertStatus(301);
        $this->get('/jobs?location=Deutschland')->assertRedirect(route('landing', 'jobs-in-germany'));
        $this->get('/jobs?location=UK')->assertRedirect(route('landing', 'jobs-in-uk'));
        $this->get('/jobs?location=Hamburg')->assertOk();
    }

    public function test_country_filter_combines_with_other_filters(): void
    {
        JobListing::factory()->create(['location' => 'Munich', 'category' => JobCategory::Ai, 'title' => 'Munich AI Role']);
        JobListing::factory()->create(['location' => 'Munich', 'category' => JobCategory::Sales, 'title' => 'Munich Sales Role']);

        $this->get('/jobs?location=Germany&category=ai')->assertOk()->assertSee('Munich AI Role')->assertDontSee('Munich Sales Role');
    }

    public function test_removing_the_location_on_a_country_page_leads_to_all_jobs(): void
    {
        $this->get('/jobs-in-germany')->assertOk()->assertSee('<a href="'.route('jobs.index').'" class="chip-brand hover:bg-brand-100">Germany ✕</a>', false);
    }

    public function test_country_pages_with_enough_jobs_are_linked_from_the_home_page_and_sitemap(): void
    {
        JobListing::factory()->count(3)->create(['location' => 'Singapore']);
        JobListing::factory()->create(['location' => 'Tokyo']);

        $this->get('/')->assertSeeInOrder(['Jobs by country', 'Jobs in Singapore'])->assertDontSee('Jobs in Japan');
        $this->get('/sitemaps/pages.xml')
            ->assertSee('<loc>'.route('landing', 'jobs-in-singapore').'</loc>', false)
            ->assertDontSee(route('landing', 'jobs-in-japan'), false);
    }

    public function test_job_page_links_to_its_country_page(): void
    {
        $job = JobListing::factory()->count(3)->create(['location' => 'Frankfurt'])->first();

        $this->get(route('jobs.show', $job))->assertSee('href="'.route('landing', 'jobs-in-germany').'"', false);
    }
}

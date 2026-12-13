<?php

namespace Tests\Feature;

use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Models\Skill;
use App\Services\JobImporter;
use App\Services\KeywordDatabaseEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Scout\EngineManager;
use Tests\TestCase;

class JobSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $skillNames
     */
    private function jobWithSkills(array $attributes, array $skillNames = []): JobListing
    {
        $job = JobListing::factory()->create($attributes);

        foreach ($skillNames as $name) {
            $job->skills()->attach(Skill::firstOrCreate(['slug' => strtolower($name)], ['name' => $name]));
        }
        $job->refreshSkillNames();

        return $job;
    }

    public function test_the_database_driver_is_the_default_and_matches_word_by_word(): void
    {
        $this->assertInstanceOf(KeywordDatabaseEngine::class, app(EngineManager::class)->engine());
    }

    public function test_every_word_must_match_the_title_company_or_skills(): void
    {
        $this->jobWithSkills(['title' => 'Senior Mobile Developer', 'company' => 'Acme'], ['Flutter']);
        $this->jobWithSkills(['title' => 'Senior Backend Engineer', 'company' => 'Acme'], ['Go']);
        $this->jobWithSkills(['title' => 'Junior App Developer', 'company' => 'Flutterly'], ['Dart']);

        $this->get('/jobs?q=senior+flutter')
            ->assertOk()
            ->assertSee('Senior Mobile Developer')
            ->assertDontSee('Senior Backend Engineer')
            ->assertDontSee('Junior App Developer');

        $this->get('/jobs?q=flutter')
            ->assertOk()
            ->assertSee('Senior Mobile Developer')
            ->assertSee('Junior App Developer')
            ->assertDontSee('Senior Backend Engineer');
    }

    public function test_keyword_search_keeps_the_filters_working(): void
    {
        $this->jobWithSkills(['title' => 'Laravel Developer', 'work_mode' => WorkMode::Remote, 'is_india' => true, 'salary' => '₹20L'], ['PHP']);
        $this->jobWithSkills(['title' => 'Laravel Onsite Developer', 'work_mode' => WorkMode::Onsite, 'is_india' => true, 'salary' => '₹20L'], ['PHP']);
        $this->jobWithSkills(['title' => 'Laravel Unpaid Developer', 'work_mode' => WorkMode::Remote, 'is_india' => true], ['PHP']);
        $this->jobWithSkills(['title' => 'Laravel Abroad Developer', 'work_mode' => WorkMode::Remote, 'is_india' => false, 'salary' => '$90k'], ['PHP']);
        $this->jobWithSkills(['title' => 'Laravel Untagged Developer', 'work_mode' => WorkMode::Remote, 'is_india' => true, 'salary' => '₹20L']);
        JobListing::factory()->inactive()->create(['title' => 'Laravel Closed Developer', 'work_mode' => WorkMode::Remote]);

        $this->get('/jobs?q=laravel&mode[]=remote&india=1&salary=1&skills[]=php')
            ->assertOk()
            ->assertSee('Laravel Developer')
            ->assertDontSee('Laravel Onsite Developer')
            ->assertDontSee('Laravel Unpaid Developer')
            ->assertDontSee('Laravel Abroad Developer')
            ->assertDontSee('Laravel Untagged Developer')
            ->assertDontSee('Laravel Closed Developer');
    }

    public function test_relevant_sort_puts_title_matches_before_skill_matches(): void
    {
        $this->jobWithSkills(['title' => 'Platform Engineer', 'posted_at' => now()->toDateString()], ['Kotlin']);
        $this->jobWithSkills(['title' => 'Kotlin Engineer', 'posted_at' => now()->subDays(10)->toDateString()]);

        $this->get('/jobs?q=kotlin')
            ->assertOk()
            ->assertSeeInOrder(['Kotlin Engineer', 'Platform Engineer']);
    }

    public function test_search_paginates_with_the_query_string(): void
    {
        JobListing::factory()->count(25)->create(['title' => 'Rust Engineer']);

        $response = $this->get('/jobs?q=rust');

        $response->assertOk();
        $this->assertSame(25, $response->viewData('jobs')->total());
        $this->assertStringContainsString('q=rust', $response->viewData('jobs')->nextPageUrl());
    }

    public function test_an_external_engine_returns_ids_and_the_database_applies_the_filters(): void
    {
        config(['scout.driver' => 'collection']);

        $this->jobWithSkills(['title' => 'Elixir Remote Engineer', 'work_mode' => WorkMode::Remote]);
        $this->jobWithSkills(['title' => 'Elixir Onsite Engineer', 'work_mode' => WorkMode::Onsite]);
        JobListing::factory()->inactive()->create(['title' => 'Elixir Closed Engineer', 'work_mode' => WorkMode::Remote]);
        $this->jobWithSkills(['title' => 'Scala Engineer', 'work_mode' => WorkMode::Remote]);

        $this->get('/jobs?q=elixir&mode[]=remote')
            ->assertOk()
            ->assertSee('Elixir Remote Engineer')
            ->assertDontSee('Elixir Onsite Engineer')
            ->assertDontSee('Elixir Closed Engineer')
            ->assertDontSee('Scala Engineer');
    }

    public function test_importer_keeps_skill_names_searchable(): void
    {
        $job = JobListing::factory()->create(['title' => 'Backend Engineer', 'description' => 'We use Python and Django every day.']);

        app(JobImporter::class)->syncSkills($job);

        $this->assertStringContainsString('Python', (string) $job->fresh()->skill_names);
        $this->get('/jobs?q=django')->assertOk()->assertSee('Backend Engineer');
    }
}

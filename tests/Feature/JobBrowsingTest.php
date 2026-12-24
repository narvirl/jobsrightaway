<?php

namespace Tests\Feature;

use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobBrowsingTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_latest_jobs(): void
    {
        $job = JobListing::factory()->create(['title' => 'Staff Rust Wizard']);

        $this->get('/')->assertOk()->assertSee('Staff Rust Wizard')->assertSee($job->company);
    }

    public function test_jobs_can_be_searched_and_filtered(): void
    {
        $python = Skill::create(['name' => 'Python', 'slug' => 'python']);
        $remotePython = JobListing::factory()->create(['title' => 'Python Backend Engineer', 'work_mode' => WorkMode::Remote]);
        $remotePython->skills()->attach($python);
        JobListing::factory()->create(['title' => 'Python Onsite Engineer', 'work_mode' => WorkMode::Onsite]);
        JobListing::factory()->create(['title' => 'Golang Engineer', 'work_mode' => WorkMode::Remote]);
        JobListing::factory()->inactive()->create(['title' => 'Python Closed Role', 'work_mode' => WorkMode::Remote]);

        $this->get('/jobs?q=python&mode[]=remote')
            ->assertOk()
            ->assertSee('Python Backend Engineer')
            ->assertDontSee('Python Onsite Engineer')
            ->assertDontSee('Golang Engineer')
            ->assertDontSee('Python Closed Role');

        $this->get('/jobs?skills[]=python')->assertRedirect(route('landing', 'python-jobs'));

        $this->get(route('landing', 'python-jobs'))
            ->assertOk()
            ->assertSee('Python Backend Engineer')
            ->assertDontSee('Python Onsite Engineer');
    }

    public function test_invalid_filter_values_are_left_out_of_the_search(): void
    {
        $this->get('/jobs?mode[]=moon&q=php&page=3')
            ->assertRedirect(route('jobs.index', ['q' => 'php']))
            ->assertSessionHas('status');
    }

    public function test_job_page_counts_views_and_links_into_the_funnel(): void
    {
        $job = JobListing::factory()->create();

        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee($job->title)
            ->assertSee(route('jobs.insights', $job));

        $this->assertSame(1, $job->fresh()->views);

        $this->get(route('jobs.insights', $job))
            ->assertOk()
            ->assertSee(route('jobs.apply', $job), false)
            ->assertSee(route('jobs.go', $job), false);
    }

    public function test_expired_jobs_are_gone(): void
    {
        $job = JobListing::factory()->inactive()->create();

        $this->get(route('jobs.show', $job))->assertStatus(410);
    }

    public function test_recommended_order_puts_higher_ranked_jobs_first(): void
    {
        JobListing::factory()->create(['title' => 'Plain Onsite Role', 'rank_score' => 0, 'posted_at' => now()]);
        JobListing::factory()->create(['title' => 'Remote Flutter Lead', 'rank_score' => 7, 'posted_at' => now()->subDays(5)]);

        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSeeInOrder(['Remote Flutter Lead', 'Plain Onsite Role']);
    }

    public function test_jobs_can_be_filtered_to_india(): void
    {
        JobListing::factory()->create(['title' => 'Pune Android Developer', 'is_india' => true]);
        JobListing::factory()->create(['title' => 'Austin Android Developer', 'is_india' => false]);

        $this->get(route('landing', 'jobs-in-india'))
            ->assertOk()
            ->assertSee('Pune Android Developer')
            ->assertDontSee('Austin Android Developer');
    }
}

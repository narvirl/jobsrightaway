<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Services\JobImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jobscraper.max_age_days' => 30]);
    }

    /**
     * @return array<string, string>
     */
    private function row(array $overrides = []): array
    {
        return [
            'source' => 'ats:greenhouse', 'title' => 'Senior Flutter Developer', 'company' => 'acmecorp',
            'location' => 'Remote', 'url' => 'https://boards.greenhouse.io/acmecorp/jobs/7',
            'posted' => now()->subDays(2)->toDateString(), 'salary' => '', 'experience' => '',
            'description' => 'Build our Flutter app.', 'job_type' => '', 'tags' => '',
            ...$overrides,
        ];
    }

    public function test_jobs_posted_over_a_month_ago_are_off_the_site_before_the_expire_command_runs(): void
    {
        $old = JobListing::factory()->create(['title' => 'Old Flutter Role', 'posted_at' => now()->subDays(31)->toDateString()]);
        $edge = JobListing::factory()->create(['title' => 'Edge Flutter Role', 'posted_at' => now()->subDays(30)->toDateString()]);

        $this->assertTrue($old->fresh()->is_active);
        $this->assertSame([$edge->id], JobListing::active()->pluck('id')->all());
        $this->assertFalse($old->isLive());

        $this->get(route('jobs.show', $old))->assertStatus(410);
        $this->get(route('jobs.show', $edge))->assertOk();
        $this->get(route('jobs.index'))->assertSee('Edge Flutter Role')->assertDontSee('Old Flutter Role');
        $this->get(route('home'))->assertDontSee('Old Flutter Role');
        $this->get(route('sitemap.jobs', ['page' => 1]))->assertSee($edge->slug)->assertDontSee($old->slug);
    }

    public function test_the_import_date_stands_in_for_a_missing_posting_date(): void
    {
        $undated = JobListing::factory()->create(['posted_at' => null, 'created_at' => now()->subDays(40)]);
        $recent = JobListing::factory()->create(['posted_at' => null, 'created_at' => now()->subDays(5)]);

        $this->assertSame([$recent->id], JobListing::active()->pluck('id')->all());
        $this->assertTrue($undated->isPastMaxAge());
    }

    public function test_the_expire_command_switches_old_jobs_off(): void
    {
        $old = JobListing::factory()->create(['posted_at' => now()->subDays(45)->toDateString()]);
        $direct = JobListing::factory()->create(['source' => JobListing::DIRECT_SOURCE, 'posted_at' => now()->subDays(35)->toDateString()]);
        $fresh = JobListing::factory()->create(['posted_at' => now()->subDays(10)->toDateString()]);

        $this->artisan('jobs:expire')->assertSuccessful();

        $this->assertFalse($old->fresh()->is_active);
        $this->assertFalse($direct->fresh()->is_active);
        $this->assertTrue($fresh->fresh()->is_active);
    }

    public function test_seeing_an_expired_job_again_in_a_scrape_does_not_bring_it_back(): void
    {
        $importer = app(JobImporter::class);
        $importer->import([$this->row(['posted' => now()->toDateString()])]);
        $job = JobListing::sole();

        $this->travel(29)->days();
        $importer->import([$this->row(['posted' => now()->toDateString()])]);
        $this->assertTrue($job->fresh()->is_active);

        $this->travel(2)->days();
        $importer->import([$this->row(['posted' => now()->toDateString()])]);

        $this->assertFalse($job->fresh()->is_active);
        $this->assertSame(0, JobListing::active()->count());
    }

    public function test_jobs_already_too_old_when_first_scraped_are_not_imported(): void
    {
        $stats = app(JobImporter::class)->import([$this->row(['posted' => now()->subDays(40)->toDateString()])]);

        $this->assertSame(1, $stats['skipped']);
        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_an_expired_job_stays_off_when_an_admin_unhides_it(): void
    {
        $job = JobListing::factory()->create(['posted_at' => now()->subDays(40)->toDateString()]);
        $job->hide();

        $job->unhide();

        $this->assertFalse($job->fresh()->is_active);
    }
}

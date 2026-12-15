<?php

namespace Tests\Feature;

use App\Enums\JobType;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Services\JobPostingSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobPostingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_employment_types_use_google_codes(): void
    {
        $schema = app(JobPostingSchema::class);

        $this->assertSame('CONTRACTOR', $schema->for(JobListing::factory()->create(['job_type' => JobType::Contract]))['employmentType']);
        $this->assertSame('INTERN', $schema->for(JobListing::factory()->create(['job_type' => JobType::Internship]))['employmentType']);
        $this->assertSame('FULL_TIME', $schema->for(JobListing::factory()->create(['job_type' => JobType::FullTime]))['employmentType']);
    }

    public function test_valid_through_follows_the_importers_expiry_rules(): void
    {
        config(['jobscraper.max_age_days' => 60, 'jobscraper.expire_after_days' => 10]);
        $job = JobListing::factory()->create(['posted_at' => now()->subDays(5)->toDateString(), 'last_seen_at' => now()->subDays(2)]);

        $validThrough = $this->schemaFor($job)['validThrough'];

        $this->assertSame(now()->addDays(8)->endOfDay()->toAtomString(), $validThrough);
    }

    public function test_remote_india_job_names_the_country_and_salary(): void
    {
        $job = JobListing::factory()->create([
            'work_mode' => WorkMode::Remote, 'is_india' => true, 'location' => 'Bengaluru, India', 'salary' => '₹20-30 LPA',
        ]);

        $schema = $this->schemaFor($job);

        $this->assertSame('TELECOMMUTE', $schema['jobLocationType']);
        $this->assertSame([['@type' => 'Country', 'name' => 'India']], $schema['applicantLocationRequirements']);
        $this->assertSame('IN', $schema['jobLocation']['address']['addressCountry']);
        $this->assertSame('INR', $schema['baseSalary']['currency']);
        $this->assertStringStartsWith('<p>', $schema['description']);
    }

    public function test_worldwide_remote_job_has_no_made_up_location(): void
    {
        $job = JobListing::factory()->create(['work_mode' => WorkMode::Remote, 'is_india' => false, 'location' => 'Remote', 'salary' => 'Competitive']);

        $schema = $this->schemaFor($job);

        $this->assertArrayNotHasKey('jobLocation', $schema);
        $this->assertArrayNotHasKey('applicantLocationRequirements', $schema);
        $this->assertArrayNotHasKey('baseSalary', $schema);
    }

    public function test_job_page_embeds_the_schema_and_closed_jobs_answer_gone(): void
    {
        $job = JobListing::factory()->create(['job_type' => JobType::Contract]);

        $this->get(route('jobs.show', $job))->assertOk()->assertSee('"employmentType":"CONTRACTOR"', false);

        $job->update(['is_active' => false]);
        $this->get(route('jobs.show', $job))->assertStatus(410);
    }

    /**
     * @return array<string, mixed>
     */
    private function schemaFor(JobListing $job): array
    {
        return app(JobPostingSchema::class)->for($job);
    }
}

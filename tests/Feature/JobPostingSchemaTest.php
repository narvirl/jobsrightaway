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

        $this->assertSame('CONTRACTOR', $schema->for(JobListing::factory()->create(['job_type' => JobType::Contract, 'work_mode' => WorkMode::Onsite]))['employmentType']);
        $this->assertSame('INTERN', $schema->for(JobListing::factory()->create(['job_type' => JobType::Internship, 'work_mode' => WorkMode::Onsite]))['employmentType']);
        $this->assertSame('FULL_TIME', $schema->for(JobListing::factory()->create(['job_type' => JobType::FullTime, 'work_mode' => WorkMode::Onsite]))['employmentType']);
    }

    public function test_valid_through_follows_the_importers_expiry_rules(): void
    {
        config(['jobscraper.max_age_days' => 60, 'jobscraper.expire_after_days' => 10]);
        $job = JobListing::factory()->create(['posted_at' => now()->subDays(5)->toDateString(), 'last_seen_at' => now()->subDays(2), 'work_mode' => WorkMode::Onsite]);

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
        $this->assertSame(['@type' => 'PostalAddress', 'addressLocality' => 'Bengaluru', 'addressCountry' => 'IN'], $schema['jobLocation']['address']);
        $this->assertSame('INR', $schema['baseSalary']['currency']);
        $this->assertStringStartsWith('<p>', $schema['description']);
    }

    public function test_remote_job_without_a_known_country_gets_no_job_posting(): void
    {
        $job = JobListing::factory()->create(['work_mode' => WorkMode::Remote, 'is_india' => false, 'location' => 'Remote']);

        $this->assertNull(app(JobPostingSchema::class)->for($job));
        $this->get(route('jobs.show', $job))->assertOk()->assertDontSee('"@type":"JobPosting"', false)->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_remote_job_names_every_country_its_location_mentions(): void
    {
        $job = JobListing::factory()->create(['work_mode' => WorkMode::Remote, 'is_india' => false, 'location' => 'Remote (US or Canada)', 'salary' => 'Competitive']);

        $schema = $this->schemaFor($job);

        $this->assertEqualsCanonicalizing(['United States', 'Canada'], array_column($schema['applicantLocationRequirements'], 'name'));
        $this->assertArrayNotHasKey('baseSalary', $schema);
    }

    public function test_job_without_a_description_gets_no_job_posting(): void
    {
        $job = JobListing::factory()->create(['description' => '', 'work_mode' => WorkMode::Onsite, 'location' => 'Pune, Maharashtra, India']);

        $this->assertNull(app(JobPostingSchema::class)->for($job));
    }

    public function test_onsite_address_has_locality_region_and_country_but_nothing_invented(): void
    {
        $job = JobListing::factory()->create(['work_mode' => WorkMode::Onsite, 'is_india' => false, 'location' => 'Austin, TX']);

        $address = $this->schemaFor($job)['jobLocation']['address'];

        $this->assertSame(['@type' => 'PostalAddress', 'addressLocality' => 'Austin', 'addressRegion' => 'TX', 'addressCountry' => 'US'], $address);
    }

    public function test_job_page_embeds_the_schema_and_closed_jobs_answer_gone(): void
    {
        $job = JobListing::factory()->create(['job_type' => JobType::Contract, 'work_mode' => WorkMode::Onsite]);

        $this->get(route('jobs.show', $job))->assertOk()->assertSee('"employmentType":"CONTRACTOR"', false);

        $job->update(['is_active' => false]);
        $this->get(route('jobs.show', $job))->assertStatus(410);
    }

    /**
     * @return array<string, mixed>
     */
    private function schemaFor(JobListing $job): array
    {
        $schema = app(JobPostingSchema::class)->for($job);
        $this->assertNotNull($schema);

        return $schema;
    }
}

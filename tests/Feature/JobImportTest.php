<?php

namespace Tests\Feature;

use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\WorkMode;
use App\Models\JobListing;
use App\Services\JobImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function row(array $overrides = []): array
    {
        return [
            'source' => 'ats:greenhouse', 'title' => 'Senior Data Engineer', 'company' => 'acmecorp',
            'location' => 'Remote - US', 'url' => 'https://boards.greenhouse.io/acmecorp/jobs/1',
            'posted' => now()->subDays(2)->toDateString(), 'salary' => '', 'experience' => '',
            'description' => 'We use Python, Spark and AWS. You will build pipelines.', 'job_type' => '', 'tags' => '',
            ...$overrides,
        ];
    }

    public function test_rows_are_classified_and_deduplicated(): void
    {
        $importer = app(JobImporter::class);

        $first = $importer->import([$this->row(), $this->row(['title' => '', 'url' => 'https://x.test/2'])]);
        $second = $importer->import([$this->row(['title' => 'Senior Data Engineer II'])]);

        $this->assertSame(['created' => 1, 'updated' => 0, 'skipped' => 1, 'expired' => 0], $first);
        $this->assertSame(1, $second['updated']);

        $job = JobListing::sole();
        $this->assertSame('Acmecorp', $job->company);
        $this->assertSame(JobCategory::Data, $job->category);
        $this->assertSame(WorkMode::Remote, $job->work_mode);
        $this->assertSame(JobType::FullTime, $job->job_type);
        $this->assertEqualsCanonicalizing(['Python', 'Spark', 'AWS'], $job->skills->pluck('name')->all());
    }

    public function test_jobs_not_seen_recently_are_expired(): void
    {
        $stale = JobListing::factory()->create(['last_seen_at' => now()->subDays(30)]);
        $old = JobListing::factory()->create(['posted_at' => now()->subDays(90)]);
        $fresh = JobListing::factory()->create();

        $this->assertSame(2, app(JobImporter::class)->expireStale());
        $this->assertFalse($stale->fresh()->is_active);
        $this->assertFalse($old->fresh()->is_active);
        $this->assertTrue($fresh->fresh()->is_active);
    }

    public function test_import_command_reads_a_scrape_file(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'scrape').'.json';
        file_put_contents($path, json_encode([$this->row()]));

        $this->artisan('jobs:import', ['file' => $path])->assertSuccessful();
        $this->assertDatabaseCount('job_listings', 1);

        unlink($path);
    }

    public function test_imported_text_is_tidied(): void
    {
        app(JobImporter::class)->import([$this->row([
            'location' => 'Riyadh, UAE', 'salary' => 'AED1 - AED1 per year',
            'description' => 'Build pipelines with Python. Find Jobs in Germany on Arbeitnow',
        ])]);

        $job = JobListing::sole();
        $this->assertSame('Riyadh, Saudi Arabia', $job->location);
        $this->assertNull($job->salary);
        $this->assertStringNotContainsString('Arbeitnow', $job->description);
    }
}

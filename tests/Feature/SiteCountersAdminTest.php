<?php

namespace Tests\Feature;

use App\Filament\Resources\JobListings\Pages\ListJobListings;
use App\Filament\Resources\ScrapedJobs\Pages\ListScrapedJobs;
use App\Filament\Widgets\SiteCounterStats;
use App\Filament\Widgets\TopViewedJobs;
use App\Models\JobListing;
use App\Models\User;
use Filament\Pages\Dashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiteCountersAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));
        $this->signInToAdmin($admin);
    }

    /**
     * Set a job's counters directly, the way VisitorCounter stores them.
     */
    private function setCounters(JobListing $job, int $views, int $applyClicks): void
    {
        DB::table('job_listings')->where('id', $job->id)->update(['views' => $views, 'apply_clicks' => $applyClicks]);
    }

    public function test_dashboard_shows_site_visitors_job_views_and_apply_clicks(): void
    {
        DB::table('site_counters')->where('name', 'visitors')->update(['count' => 1234]);
        $this->setCounters(JobListing::factory()->create(), 900, 45);
        $this->setCounters(JobListing::factory()->create(), 100, 5);
        JobListing::factory()->create();

        Livewire::test(SiteCounterStats::class)
            ->assertSee('Site visitors')
            ->assertSee('1,234')
            ->assertSee('1,000')
            ->assertSee('2 jobs viewed at least once')
            ->assertSee('50')
            ->assertSee('5% of job views');

        $this->get(Dashboard::getUrl())->assertOk()->assertSeeLivewire(SiteCounterStats::class)->assertSeeLivewire(TopViewedJobs::class);
    }

    public function test_dashboard_stats_show_zero_before_anything_is_counted(): void
    {
        Livewire::test(SiteCounterStats::class)
            ->assertOk()
            ->assertSee('0% of job views');
    }

    public function test_most_viewed_jobs_lists_only_viewed_jobs_by_views(): void
    {
        $popular = JobListing::factory()->create();
        $quiet = JobListing::factory()->create();
        $unseen = JobListing::factory()->create();
        $this->setCounters($popular, 50, 10);
        $this->setCounters($quiet, 3, 0);

        Livewire::test(TopViewedJobs::class)
            ->assertCanSeeTableRecords([$popular, $quiet], inOrder: true)
            ->assertCanNotSeeTableRecords([$unseen])
            ->assertSee('20%');
    }

    public function test_job_tables_can_be_sorted_by_views_and_apply_clicks(): void
    {
        $scrapedLow = JobListing::factory()->create();
        $scrapedHigh = JobListing::factory()->create();
        $this->setCounters($scrapedLow, 2, 9);
        $this->setCounters($scrapedHigh, 20, 1);

        Livewire::test(ListScrapedJobs::class)
            ->sortTable('views', 'desc')
            ->assertCanSeeTableRecords([$scrapedHigh, $scrapedLow], inOrder: true)
            ->sortTable('apply_clicks', 'desc')
            ->assertCanSeeTableRecords([$scrapedLow, $scrapedHigh], inOrder: true);

        $postLow = JobListing::factory()->directPost()->create();
        $postHigh = JobListing::factory()->directPost()->create();
        $this->setCounters($postLow, 1, 0);
        $this->setCounters($postHigh, 8, 2);

        Livewire::test(ListJobListings::class)
            ->filterTable('review_status', null)
            ->sortTable('views', 'desc')
            ->assertCanSeeTableRecords([$postHigh, $postLow], inOrder: true);
    }

    public function test_most_viewed_jobs_cuts_long_titles_and_subtitles_with_an_ellipsis(): void
    {
        $job = JobListing::factory()->create([
            'title' => 'Senior Staff Principal Backend Platform Engineer for Distributed Payments Infrastructure',
            'company' => 'An Extremely Long Company Name Private Limited',
            'location' => 'Bengaluru, Karnataka, India',
        ]);
        $this->setCounters($job, 5, 1);

        Livewire::test(TopViewedJobs::class)
            ->assertCanSeeTableRecords([$job])
            ->assertSee('Senior Staff Principal Backend Platform Engineer for Distrib...')
            ->assertSee('An Extremely Long Company Name Private Limited · Bengaluru,...')
            ->assertSee('Distributed Payments Infrastructure · An Extremely Long Company Name Private Limited · Bengaluru, Karnataka, India');
    }
}

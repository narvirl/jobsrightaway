<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Services\VisitorCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicCountersTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0 Safari/537.36';

    private const GOOGLEBOT = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

    public function test_job_page_shows_views_and_apply_clicks(): void
    {
        $job = JobListing::factory()->create();
        DB::table('job_listings')->where('id', $job->id)->update(['views' => 41, 'apply_clicks' => 7]);

        $this->withHeader('User-Agent', self::BROWSER)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('42 views')
            ->assertSee('7 apply clicks');
    }

    public function test_a_view_counts_once_per_session_without_touching_updated_at(): void
    {
        $job = JobListing::factory()->create(['updated_at' => now()->subWeek()]);
        $updatedAt = $job->fresh()->updated_at;

        $this->withHeader('User-Agent', self::BROWSER)->get(route('jobs.show', $job))->assertOk();
        $this->withHeader('User-Agent', self::BROWSER)->get(route('jobs.show', $job))->assertOk();

        $this->assertSame(1, $job->fresh()->views);
        $this->assertEquals($updatedAt, $job->fresh()->updated_at);
    }

    public function test_bots_are_not_counted(): void
    {
        $job = JobListing::factory()->create();

        $this->withHeader('User-Agent', self::GOOGLEBOT)->get(route('jobs.show', $job))->assertOk();
        $this->withHeader('User-Agent', self::GOOGLEBOT)->get(route('jobs.go', $job))->assertRedirect($job->apply_url);

        $job->refresh();
        $this->assertSame(0, $job->views);
        $this->assertSame(0, $job->apply_clicks);
        $this->assertSame(0, $job->clicks()->count());
        $this->assertSame(0, (int) DB::table('site_counters')->where('name', 'visitors')->value('count'));
    }

    public function test_apply_clicks_count_once_per_session_but_every_click_is_logged(): void
    {
        $job = JobListing::factory()->create();

        $this->withHeader('User-Agent', self::BROWSER)->get(route('jobs.go', $job))->assertRedirect($job->apply_url);
        $this->withHeader('User-Agent', self::BROWSER)->get(route('jobs.go', $job))->assertRedirect($job->apply_url);

        $this->assertSame(1, $job->fresh()->apply_clicks);
        $this->assertSame(2, $job->clicks()->count());
    }

    public function test_site_visitor_is_counted_once_and_shown_in_the_footer(): void
    {
        $this->withHeader('User-Agent', self::BROWSER)
            ->get(route('home'))
            ->assertOk()
            ->assertCookie(VisitorCounter::VISITOR_COOKIE);

        $this->assertSame(1, (int) DB::table('site_counters')->where('name', 'visitors')->value('count'));

        $this->withHeader('User-Agent', self::BROWSER)
            ->withCookie(VisitorCounter::VISITOR_COOKIE, '1')
            ->get(route('about'))
            ->assertOk()
            ->assertCookieMissing(VisitorCounter::VISITOR_COOKIE);

        $this->assertSame(1, (int) DB::table('site_counters')->where('name', 'visitors')->value('count'));

        cache()->flush();

        $this->withHeader('User-Agent', self::BROWSER)
            ->withCookie(VisitorCounter::VISITOR_COOKIE, '1')
            ->get(route('about'))
            ->assertSeeText('1 visitor');
    }
}

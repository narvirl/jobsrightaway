<?php

namespace Tests\Feature;

use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_page_offers_a_way_on(): void
    {
        $this->get('/no-such-page/at-all')
            ->assertNotFound()
            ->assertSee('We can’t find that page')
            ->assertSee(route('jobs.index'), false)
            ->assertSee('noindex', false);
    }

    public function test_a_closed_job_says_so(): void
    {
        $job = JobListing::factory()->inactive()->create();

        $this->get(route('jobs.show', $job))->assertStatus(410)->assertSee('no longer open');
    }

    public function test_server_error_pages_need_no_database(): void
    {
        DB::enableQueryLog();

        $this->assertStringContainsString('Something went wrong on our side', view('errors.500')->render());
        $this->assertStringContainsString('We’ll be right back', view('errors.503')->render());
        $this->assertSame([], DB::getQueryLog());
    }
}

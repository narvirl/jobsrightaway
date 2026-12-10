<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.admin_domain' => 'jobsadmin.example.test', 'app.url' => 'https://jobs.example.test']);
    }

    public function test_public_pages_on_the_admin_host_redirect_to_the_main_site(): void
    {
        $this->get('http://jobsadmin.example.test/jobs?q=python')
            ->assertRedirect('https://jobs.example.test/jobs?q=python')
            ->assertStatus(301);
    }

    public function test_admin_host_robots_blocks_all_crawling(): void
    {
        $this->get('http://jobsadmin.example.test/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /', false)
            ->assertDontSee('Sitemap:', false);
    }

    public function test_main_site_is_unaffected(): void
    {
        $this->get('http://jobs.example.test/jobs')->assertOk();
    }
}

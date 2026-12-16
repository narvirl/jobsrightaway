<?php

namespace Tests\Feature;

use App\Models\JobListing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_declares_content_signals(): void
    {
        $this->app['env'] = 'production';

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee("User-agent: *\nContent-Signal: search=yes, ai-input=yes, ai-train=yes\nAllow: /", false);
    }

    public function test_html_pages_advertise_markdown_and_llms_txt_in_a_link_header(): void
    {
        $response = $this->get('/')->assertOk();

        $link = (string) $response->headers->get('Link');
        $this->assertStringContainsString('<'.url('/').'>; rel="alternate"; type="text/markdown"', $link);
        $this->assertStringContainsString('<'.route('llms').'>; rel="describedby"', $link);
        $this->assertStringContainsString('Accept', (string) $response->headers->get('Vary'));
    }

    public function test_homepage_is_served_as_markdown_when_an_agent_asks_for_it(): void
    {
        config(['ads.adsense_client' => 'ca-pub-1234567890', 'ads.default_slot' => '3333333333']);
        $job = JobListing::factory()->create(['posted_at' => now(), 'title' => 'Senior Flutter Engineer']);

        $response = $this->get('/', ['Accept' => 'text/markdown'])->assertOk();
        $markdown = $response->getContent();

        $response->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $this->assertStringStartsWith("---\ntitle: ", $markdown);
        $this->assertStringContainsString('url: "'.route('home').'"', $markdown);
        $this->assertStringContainsString('# Find tech jobs that feel right away.', $markdown);
        $this->assertStringContainsString('[Senior Flutter Engineer]('.route('jobs.show', $job).')', $markdown);
        $this->assertStringNotContainsString('<script', $markdown);
        $this->assertStringNotContainsString('<div', $markdown);
        $this->assertStringNotContainsString('adsbygoogle', $markdown);
        $this->assertStringNotContainsString('3333333333', $markdown);
    }

    public function test_browsers_still_get_html(): void
    {
        $this->get('/', ['Accept' => 'text/html,application/xhtml+xml,*/*;q=0.8'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');

        $this->get('/', ['Accept' => '*/*'])->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }

    public function test_job_search_and_job_pages_are_available_as_markdown(): void
    {
        $job = JobListing::factory()->create(['title' => 'Data Platform Engineer', 'company' => 'Acme Analytics']);

        $this->get('/jobs?q=platform', ['Accept' => 'text/markdown'])
            ->assertOk()
            ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
            ->assertSee('[Data Platform Engineer]('.route('jobs.show', $job).')', false);

        $this->get(route('jobs.show', $job), ['Accept' => 'text/markdown'])
            ->assertOk()
            ->assertSee('# Data Platform Engineer', false)
            ->assertSee('Acme Analytics', false);
    }

    public function test_homepage_links_contact_details_and_describes_more_schema_types(): void
    {
        JobListing::factory()->count(3)->create(['posted_at' => now()]);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('contact').'"', false)
            ->assertSee('href="mailto:support@jobsrightaway.com"', false)
            ->assertSee('"contactPoint":{"@type":"ContactPoint","contactType":"customer support","email":"support@jobsrightaway.com"', false)
            ->assertSee('"@type":"ItemList"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"Service"', false)
            ->assertDontSee('"telephone"', false);
    }

    public function test_contact_page_lists_the_support_email(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('href="mailto:support@jobsrightaway.com"', false)
            ->assertSee('"@type":"ContactPage"', false);
    }

    public function test_llms_txt_tells_agents_about_markdown_and_links_the_contact_page(): void
    {
        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('## For AI agents')
            ->assertSee('Accept: text/markdown')
            ->assertSee('[Contact]('.route('contact').')', false);
    }

    public function test_no_mcp_server_card_is_advertised_without_a_server(): void
    {
        $this->get('/.well-known/mcp/server-card.json')->assertNotFound();
    }
}

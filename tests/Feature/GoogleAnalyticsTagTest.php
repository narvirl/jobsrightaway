<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoogleAnalyticsTagTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_tag_is_left_out_without_a_measurement_id(): void
    {
        config(['services.google_analytics.measurement_id' => null]);

        $this->get(route('home'))->assertOk()->assertDontSee('googletagmanager.com/gtag', false);
        $this->get(route('privacy'))->assertOk()->assertDontSee('Google Analytics opt-out');
    }

    public function test_the_tag_loads_with_a_measurement_id_and_the_privacy_page_says_so(): void
    {
        config(['services.google_analytics.measurement_id' => 'G-TEST123']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST123', false)
            ->assertSee("gtag('config', \"G-TEST123\")", false)
            ->assertSee('apply_click', false);

        $this->get(route('privacy'))->assertOk()->assertSee('Google Analytics opt-out');
    }

    public function test_job_pages_send_a_view_job_event(): void
    {
        config(['services.google_analytics.measurement_id' => 'G-TEST123']);
        $job = JobListing::factory()->create(['company' => 'Acme']);

        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('trackEvent("view_job"', false)
            ->assertSee('"job_slug":"'.$job->slug.'"', false);
    }

    public function test_sign_up_is_sent_once_on_the_page_after_registering(): void
    {
        config(['services.google_analytics.measurement_id' => 'G-TEST123']);

        $this->post('/register', [
            'name' => 'Priya Sharma',
            'email' => 'priya@example.com',
            'password' => 'a-long-password-123',
            'password_confirmation' => 'a-long-password-123',
        ])->assertRedirect();

        $this->get(route('account.profile'))->assertOk()->assertSee('trackEvent("sign_up"', false);
        $this->get(route('account.profile'))->assertOk()->assertDontSee('trackEvent("sign_up"', false);
    }

    public function test_a_bad_measurement_id_is_ignored(): void
    {
        config(['services.google_analytics.measurement_id' => '"><script>alert(1)</script>']);

        $this->get(route('home'))->assertOk()->assertDontSee('googletagmanager.com/gtag', false);
    }

    public function test_sign_in_sends_a_login_event(): void
    {
        config(['services.google_analytics.measurement_id' => 'G-TEST123']);
        User::factory()->create(['email' => 'priya@example.com']);

        $this->post('/login', ['email' => 'priya@example.com', 'password' => 'password'])->assertRedirect();

        $this->get(route('account.dashboard'))->assertOk()->assertSee('trackEvent("login"', false);
    }

    public function test_tag_manager_loads_instead_of_gtag_and_gets_the_events(): void
    {
        config(['services.google_analytics.measurement_id' => 'G-TEST123', 'services.google_analytics.tag_manager_id' => 'GTM-K6PPC5RH']);
        $job = JobListing::factory()->create();

        $this->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('https://www.googletagmanager.com/gtm.js?id=GTM-K6PPC5RH', false)
            ->assertSee('https://www.googletagmanager.com/ns.html?id=GTM-K6PPC5RH', false)
            ->assertSee('dataLayer.push(Object.assign({ event: name }, params))', false)
            ->assertSee('trackEvent("view_job"', false)
            ->assertDontSee('gtag/js', false)
            ->assertDontSee("gtag('config'", false);

        $this->get(route('privacy'))->assertOk()->assertSee('Google Analytics opt-out');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\ReviewStatus;
use App\Filament\Resources\JobListings\Pages\ListJobListings;
use App\Models\JobListing;
use App\Models\User;
use App\Services\JobImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmployerJobPostingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPost(array $overrides = []): array
    {
        return [
            'title' => 'Senior Flutter Developer',
            'company' => 'Acme Apps',
            'company_website' => 'https://acme.example',
            'location' => 'Pune, India',
            'work_mode' => 'hybrid',
            'job_type' => 'full-time',
            'experience_level' => 'senior',
            'category' => 'mobile',
            'salary' => '₹25–35 LPA',
            'description' => str_repeat('Build and ship our Flutter apps with a small, friendly team. ', 5),
            'apply_method' => 'url',
            'apply_url' => 'https://acme.example/careers/flutter',
            'genuine' => '1',
            ...$overrides,
        ];
    }

    public function test_guests_see_the_free_posting_landing_page_but_cannot_post(): void
    {
        $this->get(route('employer.create'))
            ->assertOk()
            ->assertSee('Create a free account to post')
            ->assertDontSee('Submit job for free');

        $this->post(route('employer.store'), $this->validPost())->assertRedirect(route('login'));
        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_a_posted_job_waits_for_review_before_going_live(): void
    {
        $employer = User::factory()->create();

        $this->actingAs($employer)
            ->post(route('employer.store'), $this->validPost())
            ->assertRedirect(route('account.jobs.index'));

        $job = JobListing::firstOrFail();
        $this->assertSame($employer->id, $job->user_id);
        $this->assertSame(ReviewStatus::Pending, $job->review_status);
        $this->assertFalse($job->is_active);
        $this->assertTrue($job->is_india);
        $this->assertTrue($job->skills()->where('slug', 'flutter')->exists());

        $this->get(route('jobs.index'))->assertDontSee('Senior Flutter Developer');
        $this->get(route('account.jobs.index'))->assertOk()->assertSee('Senior Flutter Developer')->assertSee('In review');
    }

    public function test_posts_must_be_confirmed_genuine_and_say_how_to_apply(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('employer.store'), $this->validPost(['genuine' => null, 'apply_url' => null]))
            ->assertSessionHasErrors(['genuine', 'apply_url']);
    }

    public function test_email_applications_are_sent_to_a_mailto_link(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('employer.store'), $this->validPost(['apply_method' => 'email', 'apply_url' => null, 'apply_email' => 'jobs@acme.example']));

        $job = JobListing::firstOrFail();
        $this->assertSame('mailto:jobs@acme.example', $job->apply_url);
        $this->assertSame('jobs@acme.example', $job->applyEmail());
    }

    public function test_admins_approve_or_reject_posts_from_the_review_queue(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));
        $pending = JobListing::factory()->directPost()->create(['title' => 'Engineering Manager']);
        $spam = JobListing::factory()->directPost()->create(['title' => 'Earn money fast']);

        $this->actingAs($admin);

        Livewire::test(ListJobListings::class)
            ->assertCanSeeTableRecords([$pending, $spam])
            ->callTableAction('approve', $pending)
            ->callTableAction('reject', $spam, data: ['note' => 'Asks candidates for a fee.']);

        $this->assertTrue($pending->fresh()->is_active);
        $this->assertSame(ReviewStatus::Approved, $pending->fresh()->review_status);
        $this->assertFalse($spam->fresh()->is_active);
        $this->assertSame('Asks candidates for a fee.', $spam->fresh()->review_note);

        $this->get(route('jobs.show', $pending))->assertOk()->assertSee('Posted by the employer');
    }

    public function test_admin_posts_go_live_immediately(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));

        $this->actingAs($admin)->post(route('employer.store'), $this->validPost());

        $this->assertTrue(JobListing::firstOrFail()->is_active);
    }

    public function test_employers_can_edit_and_close_only_their_own_posts(): void
    {
        $employer = User::factory()->create();
        $job = JobListing::factory()->directPost($employer)->create(['review_status' => ReviewStatus::Approved, 'is_active' => true]);

        $this->actingAs(User::factory()->create())->get(route('account.jobs.edit', $job))->assertForbidden();
        $this->post(route('account.jobs.close', $job))->assertForbidden();

        $this->actingAs($employer)
            ->put(route('account.jobs.update', $job), $this->validPost(['title' => 'Lead Flutter Developer']))
            ->assertRedirect(route('account.jobs.index'));
        $this->assertSame('Lead Flutter Developer', $job->fresh()->title);
        $this->assertSame(ReviewStatus::Pending, $job->fresh()->review_status, 'Edits go back to review.');

        $this->post(route('account.jobs.close', $job))->assertRedirect(route('account.jobs.index'));
        $this->assertSame(ReviewStatus::Closed, $job->fresh()->review_status);
        $this->assertFalse($job->fresh()->is_active);
    }

    public function test_scraper_expiry_leaves_live_employer_posts_alone(): void
    {
        $post = JobListing::factory()->directPost()->create(['review_status' => ReviewStatus::Approved, 'is_active' => true, 'last_seen_at' => now()->subMonth(), 'posted_at' => now()->subDays(20)]);
        $scraped = JobListing::factory()->create(['last_seen_at' => now()->subMonth(), 'posted_at' => now()->subDays(20)]);

        app(JobImporter::class)->expireStale();

        $this->assertTrue($post->fresh()->is_active);
        $this->assertFalse($scraped->fresh()->is_active);
    }
}

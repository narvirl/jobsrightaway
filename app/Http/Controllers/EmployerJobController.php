<?php

namespace App\Http\Controllers;

use App\Enums\JobCategory;
use App\Enums\ReviewStatus;
use App\Http\Requests\JobPostRequest;
use App\Models\JobListing;
use App\Services\JobClassifier;
use App\Services\JobFacets;
use App\Services\JobImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Free job posting for employers: post, list, edit and close their own jobs.
 */
class EmployerJobController extends Controller
{
    public function __construct(private JobClassifier $classifier, private JobImporter $importer, private JobFacets $facets) {}

    /**
     * Landing page with the posting form (guests see how it works and a sign-up prompt).
     */
    public function create(Request $request): View
    {
        return view('employer.create', [
            'job' => new JobListing,
            'openPosts' => $request->user()?->jobPosts()->whereIn('review_status', [ReviewStatus::Pending, ReviewStatus::Approved])->count() ?? 0,
        ]);
    }

    public function store(JobPostRequest $request): RedirectResponse
    {
        $user = $request->user();
        $openPosts = $user->jobPosts()->whereIn('review_status', [ReviewStatus::Pending, ReviewStatus::Approved])->count();

        if ($openPosts >= config('jobboard.max_open_posts')) {
            return back()->withInput()->withErrors(['title' => 'You have reached the limit of open job posts. Close a filled job to post another.']);
        }

        $externalId = 'direct-'.Str::uuid();
        $job = new JobListing([
            'external_id' => $externalId,
            'source' => JobListing::DIRECT_SOURCE,
            'user_id' => $user->id,
            'slug' => Str::limit(Str::slug($request->validated('title').' at '.$request->validated('company')), 90, '').'-'.substr(sha1($externalId), 0, 6),
        ]);

        $this->save($job, $request);

        return redirect()->route('account.jobs.index')->with('status', $job->review_status === ReviewStatus::Approved
            ? 'Your job is live. Good luck with the hire!'
            : 'Thanks! Your job is in review and usually goes live within a day.');
    }

    public function index(Request $request): View
    {
        return view('account.jobs', [
            'jobs' => $request->user()->jobPosts()->withCount('clicks')->latest()->paginate(15),
        ]);
    }

    public function edit(JobListing $job): View
    {
        Gate::authorize('update', $job);

        return view('employer.edit', ['job' => $job]);
    }

    public function update(JobPostRequest $request, JobListing $job): RedirectResponse
    {
        Gate::authorize('update', $job);

        $this->save($job, $request);

        return redirect()->route('account.jobs.index')->with('status', $job->review_status === ReviewStatus::Approved
            ? 'Job updated.'
            : 'Job updated. Changes go live after a quick review.');
    }

    public function close(JobListing $job): RedirectResponse
    {
        Gate::authorize('update', $job);

        $job->update(['review_status' => ReviewStatus::Closed, 'is_active' => false]);
        $this->facets->flush();

        return redirect()->route('account.jobs.index')->with('status', 'Job closed. It no longer appears on the site.');
    }

    /**
     * Fill the job from the form, derive the search facets, and send it to review (or live).
     */
    private function save(JobListing $job, JobPostRequest $request): void
    {
        $data = $request->validated();
        $category = JobCategory::from($data['category']);
        $isIndia = $this->classifier->isIndia($data['location']);
        $autoApprove = config('jobboard.auto_approve_posts') || $request->user()->hasRole('admin');
        $job->fill([
            'title' => $data['title'],
            'company' => $data['company'],
            'company_website' => $data['company_website'] ?? null,
            'location' => $data['location'],
            'is_india' => $isIndia,
            'work_mode' => $data['work_mode'],
            'job_type' => $data['job_type'],
            'experience_level' => $data['experience_level'],
            'category' => $category,
            'salary' => $data['salary'] ?? null,
            'experience' => $data['experience'] ?? null,
            'description' => trim($data['description']),
            'apply_url' => $data['apply_method'] === 'email' ? 'mailto:'.$data['apply_email'] : $data['apply_url'],
            'posted_at' => now()->toDateString(),
            'last_seen_at' => now(),
            'review_status' => $autoApprove ? ReviewStatus::Approved : ReviewStatus::Pending,
            'review_note' => null,
            'is_active' => $autoApprove,
        ]);
        $job->rank_score = $this->classifier->rankScore($job->work_mode, $isIndia, $category, $job->experience_level);
        $job->save();

        $this->importer->syncSkills($job);
        $this->facets->flush();
    }
}

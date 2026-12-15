<?php

namespace App\Services;

use App\Enums\JobType;
use App\Enums\WorkMode;
use App\Models\JobListing;
use Carbon\CarbonInterface;

/**
 * schema.org JobPosting for a job page, built for Google for Jobs: only fields we really have,
 * in the shapes Google documents (https://developers.google.com/search/docs/appearance/structured-data/job-posting).
 */
class JobPostingSchema
{
    public function __construct(private SalaryParser $salaries, private LocationParser $locations) {}

    /**
     * The JobPosting, or null when the job lacks what Google requires (a description, and a
     * location or, for remote jobs, the countries applicants may live in). A JobPosting with a
     * missing required field is an error in Search Console and is not shown anyway.
     *
     * @return array<string, mixed>|null
     */
    public function for(JobListing $job): ?array
    {
        $isRemote = $job->work_mode === WorkMode::Remote;
        $countries = $job->is_india ? ['India'] : $this->locations->countriesMentioned($job->location);
        $jobLocation = $this->jobLocation($job);

        if (trim(strip_tags((string) $job->description)) === '') {
            return null;
        }

        if ($isRemote ? $countries === [] : $jobLocation === null) {
            return null;
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => $job->title,
            'description' => $this->description($job),
            'datePosted' => ($job->posted_at ?? $job->created_at)?->toDateString(),
            'validThrough' => $this->validThrough($job)->toAtomString(),
            'url' => route('jobs.show', $job),
            'directApply' => false,
            'identifier' => $job->external_id ? ['@type' => 'PropertyValue', 'name' => $job->company, 'value' => (string) $job->external_id] : null,
            'employmentType' => $this->employmentType($job->job_type),
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $job->company,
                'sameAs' => filter_var($job->company_website, FILTER_VALIDATE_URL) ? $job->company_website : null,
            ]),
            'jobLocationType' => $isRemote ? 'TELECOMMUTE' : null,
            'applicantLocationRequirements' => $isRemote
                ? array_map(fn (string $country) => ['@type' => 'Country', 'name' => $country], $countries)
                : null,
            'jobLocation' => $jobLocation,
            'baseSalary' => $this->salaries->parse($job->salary),
            'skills' => $job->relationLoaded('skills') && $job->skills->isNotEmpty() ? $job->skills->pluck('name')->implode(', ') : null,
        ], fn ($value) => $value !== null && $value !== []);
    }

    /**
     * Google's employment type codes.
     */
    private function employmentType(?JobType $type): ?string
    {
        return match ($type) {
            JobType::FullTime => 'FULL_TIME',
            JobType::PartTime => 'PART_TIME',
            JobType::Contract => 'CONTRACTOR',
            JobType::Internship => 'INTERN',
            null => null,
        };
    }

    /**
     * When the listing will leave the site: whichever comes first of the age limit and the
     * "not seen at its source" limit the importer applies, and never in the past.
     */
    private function validThrough(JobListing $job): CarbonInterface
    {
        $limits = [($job->posted_at ?? $job->created_at ?? now())->copy()->addDays((int) config('jobscraper.max_age_days'))];

        if ($job->last_seen_at && ! $job->isDirectPost()) {
            $limits[] = $job->last_seen_at->copy()->addDays((int) config('jobscraper.expire_after_days'));
        }

        $earliest = collect($limits)->sort()->first()->copy()->endOfDay();

        return $earliest->isFuture() ? $earliest : now()->addDay()->endOfDay();
    }

    /**
     * The address parts the location text really gives; street and postal code are never invented.
     *
     * @return array<string, mixed>|null
     */
    private function jobLocation(JobListing $job): ?array
    {
        $parsed = $this->locations->parse($job->location);
        $country = $parsed['country'] ?? ($job->is_india ? 'IN' : null);

        if ($parsed['locality'] === null && $country === null) {
            return null;
        }

        return [
            '@type' => 'Place',
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $parsed['locality'],
                'addressRegion' => $parsed['region'],
                'addressCountry' => $country,
            ]),
        ];
    }

    /**
     * Google asks for HTML: one paragraph element per paragraph, text escaped.
     */
    private function description(JobListing $job): string
    {
        $paragraphs = $job->descriptionParagraphs();

        if ($paragraphs === []) {
            return e($job->title.' at '.$job->company);
        }

        return implode('', array_map(fn (string $paragraph) => '<p>'.e($paragraph).'</p>', $paragraphs));
    }
}

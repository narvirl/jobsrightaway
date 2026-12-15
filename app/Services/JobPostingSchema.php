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
    /** Countries we can recognise in a remote job's location text, for applicantLocationRequirements. */
    private const COUNTRIES = [
        'India' => '/\bindia\b/i',
        'United States' => '/\b(usa?|united states|u\.s\.a?\.?)\b/i',
        'United Kingdom' => '/\b(uk|united kingdom|england|britain)\b/i',
        'Canada' => '/\bcanada\b/i',
        'Germany' => '/\bgermany\b/i',
        'Australia' => '/\baustralia\b/i',
        'Singapore' => '/\bsingapore\b/i',
        'United Arab Emirates' => '/\b(uae|united arab emirates|dubai)\b/i',
        'Netherlands' => '/\bnetherlands\b/i',
        'Ireland' => '/\bireland\b/i',
        'Spain' => '/\bspain\b/i',
        'France' => '/\bfrance\b/i',
        'Poland' => '/\bpoland\b/i',
        'Brazil' => '/\bbrazil\b/i',
        'Philippines' => '/\bphilippines\b/i',
    ];

    public function __construct(private SalaryParser $salaries) {}

    /**
     * @return array<string, mixed>
     */
    public function for(JobListing $job): array
    {
        $countries = $this->countriesIn($job);
        $isRemote = $job->work_mode === WorkMode::Remote;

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
            'applicantLocationRequirements' => $isRemote && $countries !== []
                ? array_map(fn (string $country) => ['@type' => 'Country', 'name' => $country], $countries)
                : null,
            'jobLocation' => $this->jobLocation($job, $isRemote, $countries),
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
     * @param  list<string>  $countries
     * @return array<string, mixed>|null
     */
    private function jobLocation(JobListing $job, bool $isRemote, array $countries): ?array
    {
        $location = trim((string) $job->location);

        if ($location === '' || ($isRemote && preg_match('/^(remote|anywhere|worldwide|global)\b/i', $location))) {
            return null;
        }

        return [
            '@type' => 'Place',
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $location,
                'addressCountry' => $job->is_india ? 'IN' : ($countries[0] ?? null),
            ]),
        ];
    }

    /**
     * @return list<string>
     */
    private function countriesIn(JobListing $job): array
    {
        if ($job->is_india) {
            return ['India'];
        }

        $location = (string) $job->location;

        return array_keys(array_filter(self::COUNTRIES, fn (string $pattern) => preg_match($pattern, $location) === 1));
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

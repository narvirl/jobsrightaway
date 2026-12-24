<?php

namespace App\Services;

use App\Models\JobListing;
use App\Models\Skill;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use JsonException;
use RuntimeException;
use Throwable;

/**
 * Loads the JSON written by jobscraper.py into job_listings, skills and the pivot.
 */
class JobImporter
{
    /** @var array<string, int> */
    private array $skillIds = [];

    public function __construct(private JobClassifier $classifier, private JobCopies $copies) {}

    /**
     * @return array{created: int, updated: int, skipped: int, expired: int}
     *
     * @throws JsonException
     */
    public function importFile(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Scrape file not found: {$path}");
        }

        $rows = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        return $this->import(is_array($rows) ? $rows : []);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{created: int, updated: int, skipped: int, expired: int}
     */
    public function import(array $rows): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'expired' => 0];
        $this->skillIds = Skill::pluck('id', 'slug')->all();

        foreach ($rows as $row) {
            try {
                $result = $this->importRow($row);
            } catch (Throwable $e) {
                report($e);
                $result = 'skipped';
            }
            $stats[$result]++;
        }

        $stats['expired'] = $this->expireStale();
        $this->copies->mark();

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return 'created'|'updated'|'skipped'
     */
    private function importRow(array $row): string
    {
        $title = $this->text($row['title'] ?? '', 250);
        $url = trim((string) ($row['url'] ?? ''));

        if ($title === '' || ! Str::startsWith($url, ['http://', 'https://']) || mb_strlen($title) < 3) {
            return 'skipped';
        }

        $source = $this->text($row['source'] ?? 'unknown', 50);
        $company = $this->companyName((string) ($row['company'] ?? ''), $source);
        $location = CityNames::correctCountry($this->text($row['location'] ?? '', 250));
        $description = $this->description((string) ($row['description'] ?? ''));
        $tags = $this->text($row['tags'] ?? '', 1000);
        $experience = $this->text($row['experience'] ?? '', 250);
        $externalId = sha1(Str::lower(preg_replace('/[?&](utm_[a-z]+|ref|trk)=[^&#]*/i', '', $url)));

        $workMode = $this->classifier->workMode($title, $location, $description);
        $level = $this->classifier->experienceLevel($title, $experience);
        $category = $this->classifier->category($title, $tags);
        $isIndia = $this->classifier->isIndia($location);

        $attributes = [
            'source' => $source,
            'title' => $title,
            'company' => $company,
            'location' => $location ?: null,
            'is_india' => $isIndia,
            'work_mode' => $workMode,
            'job_type' => $this->classifier->jobType($title, $this->text($row['job_type'] ?? '', 200), $description),
            'experience_level' => $level,
            'category' => $category,
            'rank_score' => $this->classifier->rankScore($workMode, $isIndia, $category, $level),
            'salary' => $this->salary((string) ($row['salary'] ?? '')),
            'experience' => $experience ?: null,
            'description' => $description ?: null,
            'apply_url' => $url,
            'last_seen_at' => now(),
            'is_active' => true,
        ];

        return DB::transaction(function () use ($externalId, $attributes, $row, $title, $company, $tags) {
            $job = JobListing::firstWhere('external_id', $externalId);
            $isNew = $job === null;

            $job ??= new JobListing([
                'external_id' => $externalId,
                'slug' => Str::limit(Str::slug($title.' at '.$company), 90, '').'-'.substr($externalId, 0, 6),
                'posted_at' => $this->date((string) ($row['posted'] ?? '')) ?? now()->toDateString(),
            ]);

            // A job first seen when already older than the age limit would only be switched off again.
            if ($isNew && $job->isPastMaxAge()) {
                return 'skipped';
            }

            // An admin's edits and hides win over the scraper: only note that the job is still listed.
            if ($job->edited_at !== null) {
                $attributes = Arr::only($attributes, ['last_seen_at', 'is_active']);
            }
            // The posting date is kept from the first import, so seeing an old job again never brings it back.
            $attributes['is_active'] = $job->hidden_at === null && ! $job->isPastMaxAge();

            $job->fill($attributes)->save();

            if ($job->edited_at === null) {
                $this->syncSkills($job, $tags);
            }

            return $isNew ? 'created' : 'updated';
        });
    }

    /**
     * Deactivate listings the scraper hasn't seen for a while, or that were posted longer ago than max_age_days.
     */
    public function expireStale(): int
    {
        return JobListing::query()
            ->where('is_active', true)
            ->where(function ($query) {
                // Employer posts are never "seen" by the scraper, so only their age expires them.
                $query->where(fn ($scraped) => $scraped->where('source', '!=', JobListing::DIRECT_SOURCE)
                    ->where('last_seen_at', '<', now()->subDays((int) config('jobscraper.expire_after_days'))))
                    ->orWhere(fn ($old) => $old->postedBefore(JobListing::oldestLiveDate()));
            })
            ->update(['is_active' => false]);
    }

    /**
     * Tag a job with the skills found in its title, tags and description.
     */
    public function syncSkills(JobListing $job, string $tags = ''): void
    {
        $job->skills()->sync($this->skillIdsFor($this->classifier->skills($job->title, $tags, (string) $job->description)));
        $job->refreshSkillNames();
    }

    /**
     * @param  list<string>  $names
     * @return list<int>
     */
    private function skillIdsFor(array $names): array
    {
        return array_map(function (string $name) {
            $slug = Str::slug(str_replace(['++', '#', '.'], ['pp', 'sharp', 'dot'], $name));

            return $this->skillIds[$slug] ??= Skill::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        }, $names);
    }

    private function companyName(string $company, string $source): string
    {
        $company = $this->text($company, 200);

        if ($company === '') {
            return 'Confidential';
        }

        // ATS sources report the board slug ("hashicorp"), so make it presentable.
        if (Str::startsWith($source, 'ats:') && $company === Str::lower($company) && ! str_contains($company, ' ')) {
            return Str::headline($company);
        }

        return $company;
    }

    private function salary(string $salary): ?string
    {
        $salary = $this->text($salary, 120);

        return preg_match('/\d/', $salary) && trim($salary, '- ') !== '' && ! SalaryText::isPlaceholder($salary) ? trim($salary, '- ') : null;
    }

    /**
     * The description without the promotional link Arbeitnow adds to the end of its listings.
     */
    private function description(string $description): string
    {
        return trim(preg_replace('/\s*Find (?:more )?(?:[\w-]+ ){0,3}Jobs in .{2,60}? on Arbeitnow\.?\s*$/iu', '', $this->text($description, 20000)));
    }

    private function date(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        try {
            $date = Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }

        return $date->isFuture() || $date->lt(now()->subYear()) ? null : $date->toDateString();
    }

    private function text(mixed $value, int $limit): string
    {
        $value = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $value)), $limit, '');
    }
}

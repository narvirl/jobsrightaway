<?php

namespace App\Models;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\ReviewStatus;
use App\Enums\WorkMode;
use App\Services\CityNames;
use App\Services\JobPlaces;
use App\Services\SalaryText;
use App\Services\SearchText;
use Database\Factories\JobListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;

#[Fillable([
    'external_id', 'source', 'user_id', 'title', 'slug', 'company', 'company_website', 'location', 'is_india', 'work_mode', 'job_type',
    'experience_level', 'category', 'salary', 'experience', 'description', 'apply_url',
    'posted_at', 'last_seen_at', 'is_active', 'hidden_at', 'edited_at', 'rank_score', 'review_status', 'review_note',
])]
class JobListing extends Model
{
    /** @use HasFactory<JobListingFactory> */
    use HasFactory;

    use Searchable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'work_mode' => WorkMode::class,
            'job_type' => JobType::class,
            'experience_level' => ExperienceLevel::class,
            'category' => JobCategory::class,
            'posted_at' => 'date',
            'last_seen_at' => 'datetime',
            'is_active' => 'boolean',
            'hidden_at' => 'datetime',
            'edited_at' => 'datetime',
            'is_india' => 'boolean',
            'is_copy' => 'boolean',
            'rank_score' => 'integer',
            'views' => 'integer',
            'apply_clicks' => 'integer',
            'review_status' => ReviewStatus::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Characters (about 100 words) a description needs for the job page to be indexed and carry ads.
     * Many job boards only share a teaser of 150 to 300 characters.
     */
    public const MIN_FULL_DESCRIPTION_LENGTH = 600;

    /** Source name for jobs employers post on the site (scraped jobs keep their board's name). */
    public const DIRECT_SOURCE = 'direct';

    /**
     * Employer who posted this job; null for scraped jobs.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<JobClick, $this>
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(JobClick::class);
    }

    /**
     * Whether an admin took this job off the site; the scraper never brings it back.
     */
    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * Take the job off the site until an admin brings it back.
     */
    public function hide(): void
    {
        $this->update(['hidden_at' => now(), 'is_active' => false]);
    }

    /**
     * Put a hidden job back on the site, unless it has expired in the meantime.
     */
    public function unhide(): void
    {
        $isFresh = ($this->last_seen_at === null || $this->last_seen_at->gte(now()->subDays((int) config('jobscraper.expire_after_days'))))
            && ! $this->isPastMaxAge();

        $this->update(['hidden_at' => null, 'is_active' => $isFresh]);
    }

    /**
     * The oldest posting date still shown on the site: jobs posted before it have expired.
     */
    public static function oldestLiveDate(): Carbon
    {
        return now()->subDays((int) config('jobscraper.max_age_days'))->startOfDay();
    }

    /**
     * The day the job was first posted: its source's date, or the day it reached the site when the source gave none.
     */
    public function originallyPostedOn(): ?Carbon
    {
        return $this->posted_at ?? $this->created_at;
    }

    /**
     * Whether the job was posted longer ago than the site keeps jobs (max_age_days), so it has expired.
     */
    public function isPastMaxAge(): bool
    {
        $postedOn = $this->originallyPostedOn();

        return $postedOn !== null && $postedOn->lt(self::oldestLiveDate());
    }

    /**
     * Whether the job is on the site: active and not past the age limit, even before `jobs:expire` has run.
     */
    public function isLive(): bool
    {
        return (bool) $this->is_active && ! $this->isPastMaxAge();
    }

    /**
     * The first live listing of this same job (title, company and location), which may be this one.
     * Boards often list one opening several times; the copies point search engines at the first.
     */
    public function firstCopy(): self
    {
        return static::query()->active()->withFullDescription()
            ->where('company', $this->company)
            ->where('title', $this->title)
            ->where('location', $this->location)
            ->orderBy('id')
            ->first() ?? $this;
    }

    /**
     * Whether the source gave enough of the job description for the page to stand on its own.
     */
    public function hasFullDescription(): bool
    {
        return mb_strlen((string) $this->description) >= self::MIN_FULL_DESCRIPTION_LENGTH;
    }

    /**
     * The page title: "Title at Company", plus the location when the same company has another
     * live job with the same title, so search engines never see two pages with one title.
     */
    public function pageTitle(): string
    {
        $title = $this->title.' at '.$this->company;

        if (! $this->location) {
            return $title;
        }

        $hasTwin = static::query()->active()
            ->whereKeyNot($this->getKey())
            ->where('company', $this->company)
            ->where('title', $this->title)
            ->exists();

        return $hasTwin ? $this->title.' ('.$this->location.') at '.$this->company : $title;
    }

    public function isDirectPost(): bool
    {
        return $this->source === self::DIRECT_SOURCE;
    }

    /**
     * The application email of a direct post that takes applications by email.
     */
    public function applyEmail(): ?string
    {
        return str_starts_with((string) $this->apply_url, 'mailto:') ? substr($this->apply_url, 7) : null;
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class);
    }

    /**
     * The text Scout searches: the title, the company and the skill names.
     *
     * With the database driver these keys are the columns that get searched, so they must stay columns.
     *
     * @return array{title: string, company: string, skill_names: string}
     */
    public function toSearchableArray(): array
    {
        return [
            'title' => (string) $this->title,
            'company' => (string) $this->company,
            'skill_names' => (string) $this->skill_names,
        ];
    }

    /**
     * Only live jobs go into an external search index (the database driver ignores this).
     */
    public function shouldBeSearchable(): bool
    {
        return $this->isLive();
    }

    /**
     * Copy the job's skill names onto the listing so they are searchable; call after changing its skills.
     */
    public function refreshSkillNames(): void
    {
        $this->skill_names = $this->skills()->orderBy('name')->pluck('name')->implode(' ') ?: null;
        $this->save();
    }

    /**
     * Jobs shown in lists and counts: live jobs, without the extra copies of a job its boards list several times.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->live()->where($query->qualifyColumn('is_copy'), false);
    }

    /**
     * Jobs with a working page, copies included. The age check keeps expired jobs off the site even before
     * `jobs:expire` has switched them off.
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true)->postedSince(self::oldestLiveDate());
    }

    /**
     * Jobs whose description is long enough for their page to be indexed (see hasFullDescription).
     */
    #[Scope]
    protected function withFullDescription(Builder $query): void
    {
        // MySQL's LENGTH() counts bytes; CHAR_LENGTH() counts characters like SQLite's LENGTH() and mb_strlen().
        $length = $query->getConnection()->getDriverName() === 'sqlite' ? 'length' : 'char_length';

        $query->whereRaw("{$length}({$query->qualifyColumn('description')}) >= ?", [self::MIN_FULL_DESCRIPTION_LENGTH]);
    }

    /**
     * Jobs whose own page belongs in search engines: a full description, and only the first of any copies.
     */
    #[Scope]
    protected function indexable(Builder $query): void
    {
        $query->whereIn($query->qualifyColumn('id'), static::query()->active()->withFullDescription()
            ->selectRaw('min(id)')
            ->groupBy('company', 'title', 'location'));
    }

    /**
     * Jobs originally posted on or after the given day (the import day stands in for a missing posting date).
     */
    #[Scope]
    protected function postedSince(Builder $query, Carbon $day): void
    {
        $postedAt = $query->qualifyColumn('posted_at');

        $query->where(fn (Builder $posted) => $posted->where($postedAt, '>=', $day->toDateString())
            ->orWhere(fn (Builder $undated) => $undated->whereNull($postedAt)->where($query->qualifyColumn('created_at'), '>=', $day)));
    }

    /**
     * Jobs originally posted before the given day: the ones the age limit expires.
     */
    #[Scope]
    protected function postedBefore(Builder $query, Carbon $day): void
    {
        $postedAt = $query->qualifyColumn('posted_at');

        $query->where(fn (Builder $posted) => $posted->where($postedAt, '<', $day->toDateString())
            ->orWhere(fn (Builder $undated) => $undated->whereNull($postedAt)->where($query->qualifyColumn('created_at'), '<', $day)));
    }

    /**
     * Apply the public search filters (all optional) coming from the jobs page query string.
     * The keyword search ("q") goes through Scout instead; see JobSearch.
     *
     * @param  array{q?: ?string, location?: ?string, type?: array<int, string>, mode?: array<int, string>, level?: array<int, string>, category?: ?string, india?: bool, skills?: array<int, string>, posted?: ?int, salary?: bool, company?: ?string}  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $location = trim((string) ($filters['location'] ?? ''));

        if ($place = JobPlaces::resolve($location)) {
            $query->whereIn('location', app(JobPlaces::class)->locations($place));
        } elseif ($location !== '') {
            $query->where(function (Builder $inner) use ($location) {
                foreach (CityNames::spellings($location) as $spelling) {
                    $inner->orWhere('location', 'like', '%'.SearchText::withoutWildcards($spelling).'%');
                }
                if (Str::contains(Str::lower($location), 'remote')) {
                    $inner->orWhere('work_mode', WorkMode::Remote);
                }
            });
        }

        foreach (['type' => 'job_type', 'mode' => 'work_mode', 'level' => 'experience_level'] as $param => $column) {
            if (! empty($filters[$param])) {
                $query->whereIn($column, (array) $filters[$param]);
            }
        }

        if (! empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        foreach ((array) ($filters['skills'] ?? []) as $skillSlug) {
            $query->whereHas('skills', fn (Builder $skill) => $skill->where('slug', $skillSlug));
        }

        if (! empty($filters['posted'])) {
            $query->where('posted_at', '>=', now()->subDays((int) $filters['posted'])->toDateString());
        }

        if (! empty($filters['india'])) {
            $query->where('is_india', true);
        }

        if (! empty($filters['salary'])) {
            $query->whereNotNull('salary')->where('salary', '!=', '');
        }

        if (! empty($filters['company'])) {
            $query->where('company', $filters['company']);
        }
    }

    /**
     * "Recommended" order: remote and India jobs, then Flutter/mobile, AI and management roles,
     * then senior positions (see JobClassifier::rankScore), newest first within each tier.
     */
    #[Scope]
    protected function recommended(Builder $query): void
    {
        $query->orderByDesc('rank_score')->latest('posted_at')->latest('id');
    }

    /**
     * Jobs curated for a job-seeker profile: skill match first, then work-mode and job-type
     * preferences, ordered by rank score and recency.
     */
    #[Scope]
    protected function forProfile(Builder $query, JobProfile $profile): void
    {
        $skillNames = collect((array) ($profile->skills ?? []))->filter()->values()->all();

        if (! empty($skillNames)) {
            $query->whereHas('skills', fn (Builder $skill) => $skill->whereIn('name', $skillNames));
        }

        if (filled($profile->work_mode_preference) && $profile->work_mode_preference !== 'any') {
            $query->where('work_mode', $profile->work_mode_preference);
        }

        if (filled($profile->desired_job_type) && $profile->desired_job_type !== 'any') {
            $query->where('job_type', $profile->desired_job_type);
        }

        $query->orderByDesc('rank_score')->latest('posted_at')->latest('id');
    }

    /**
     * The salary as shown to visitors: bare numbers from a source get thousands separators.
     */
    public function salaryLabel(): ?string
    {
        return SalaryText::format($this->salary);
    }

    /**
     * A short plain-text teaser for cards and meta descriptions.
     */
    public function excerpt(int $length = 180): string
    {
        return Str::limit((string) $this->description, $length);
    }

    /**
     * The company's initials, used for the generated logo tile.
     */
    public function companyInitials(): string
    {
        return Str::upper(Str::substr(Str::of($this->company)->replaceMatches('/[^A-Za-z0-9 ]/', '')->explode(' ')->filter()->map(fn ($word) => $word[0])->take(2)->implode(''), 0, 2)) ?: 'J';
    }

    /**
     * A stable hue for the company tile so every company gets its own colour.
     */
    public function companyHue(): int
    {
        return crc32(Str::lower($this->company)) % 360;
    }

    /**
     * Whether the listing was posted in the last 3 days.
     */
    public function isFresh(): bool
    {
        return $this->posted_at !== null && $this->posted_at->greaterThanOrEqualTo(now()->subDays(3)->startOfDay());
    }

    /**
     * Paragraphs for the detail page; scraped descriptions arrive as one long line.
     *
     * @return list<string>
     */
    public function descriptionParagraphs(): array
    {
        $text = (string) $this->description;
        $text = preg_replace('/\s+(?=(Responsibilities|Requirements|Qualifications|About (?:the|us|you)|What you|Who you|Benefits|Nice to have|You will|We offer|Your role)\b)/i', "\n\n", $text);
        $text = preg_replace('/(?<=[.!?])\s+(?=[•·▪-]\s)/u', "\n", $text);

        $paragraphs = [];
        foreach (array_filter(array_map('trim', explode("\n\n", $text))) as $block) {
            // Scraped text has lost its line breaks; regroup long blocks into a few sentences each.
            $current = '';
            foreach (preg_split('/(?<=[.!?])\s+(?=[A-Z])/u', $block) as $sentence) {
                $current = trim($current.' '.$sentence);
                if (mb_strlen($current) >= 420) {
                    $paragraphs[] = $current;
                    $current = '';
                }
            }
            if ($current !== '') {
                $paragraphs[] = $current;
            }
        }

        return $paragraphs;
    }
}

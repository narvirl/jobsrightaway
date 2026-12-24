<?php

namespace App\Services;

use App\Enums\JobType;
use App\Enums\WorkMode;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validation and clean-up for job-seeker profile fields, shared by the
 * three-step form and the account profile page.
 */
class ProfileFields
{
    /**
     * @return array<string, mixed>
     */
    public function rules(int $section): array
    {
        return match ($section) {
            1 => [
                'full_name' => ['required', 'string', 'min:2', 'max:120'],
                'email' => ['required', 'email', 'max:190'],
                'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +()\-]{6,30}$/'],
                'city' => ['required', 'string', 'max:120'],
            ],
            2 => [
                'current_title' => ['required', 'string', 'max:120'],
                'experience_years' => ['required', 'integer', 'between:0,40'],
                'skills' => ['nullable', 'array', 'max:20'],
                'skills.*' => ['string', 'max:40'],
                'other_skills' => ['nullable', 'string', 'max:300'],
                'desired_job_type' => ['required', Rule::enum(JobType::class)],
                'work_mode_preference' => ['required', Rule::enum(WorkMode::class)],
            ],
            3 => [
                'linkedin_url' => ['nullable', 'url:http,https', 'max:190'],
                'summary' => ['nullable', 'string', 'max:1000'],
                'alert_frequency' => ['required', Rule::in(['daily', 'weekly', 'never'])],
                'alerts_consent' => ['nullable', 'accepted_if:alert_frequency,daily', 'accepted_if:alert_frequency,weekly'],
            ],
        };
    }

    /**
     * Merge ticked skills with the free-text "other skills" box.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalize(array $data): array
    {
        if (array_key_exists('skills', $data) || array_key_exists('other_skills', $data)) {
            $data['skills'] = collect($data['skills'] ?? [])
                ->merge(explode(',', (string) ($data['other_skills'] ?? '')))
                ->map(fn (string $skill) => Str::limit(trim($skill), 40, ''))
                ->filter()->unique()->take(20)->values()->all();
        }

        if (array_key_exists('alert_frequency', $data)) {
            $data['alerts_consent'] = $data['alert_frequency'] !== 'never' && ! empty($data['alerts_consent']);
        }

        unset($data['other_skills'], $data['privacy'], $data['create_account'], $data['password']);

        return $data;
    }
}

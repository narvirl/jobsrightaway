<?php

namespace App\Http\Requests;

use App\Enums\ExperienceLevel;
use App\Enums\JobCategory;
use App\Enums\JobType;
use App\Enums\WorkMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:4', 'max:120'],
            'company' => ['required', 'string', 'min:2', 'max:120'],
            'company_website' => ['nullable', 'url:http,https', 'max:255'],
            'location' => ['required', 'string', 'max:120'],
            'work_mode' => ['required', Rule::enum(WorkMode::class)],
            'job_type' => ['required', Rule::enum(JobType::class)],
            'experience_level' => ['required', Rule::enum(ExperienceLevel::class)],
            'category' => ['required', Rule::enum(JobCategory::class)],
            'salary' => ['nullable', 'string', 'max:80'],
            'experience' => ['nullable', 'string', 'max:40'],
            'description' => ['required', 'string', 'min:150', 'max:12000'],
            'apply_method' => ['required', Rule::in(['url', 'email'])],
            'apply_url' => ['nullable', 'required_if:apply_method,url', 'url:http,https', 'max:500'],
            'apply_email' => ['nullable', 'required_if:apply_method,email', 'email', 'max:190'],
            'genuine' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.min' => 'Please describe the role in at least 150 characters: responsibilities, requirements and how you work.',
            'genuine.accepted' => 'Please confirm this is a genuine vacancy with no fee for candidates.',
            'apply_url.required_if' => 'Add the link where candidates apply.',
            'apply_email.required_if' => 'Add the email address candidates should apply to.',
        ];
    }
}

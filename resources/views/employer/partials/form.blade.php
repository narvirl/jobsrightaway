{{-- Job post form fields. Expects $job (a new or existing JobListing). --}}
@php
    $old = fn (string $field, mixed $default = null) => old($field, $default);
    $email = $job->applyEmail();
    $applyMethod = old('apply_method', $email ? 'email' : 'url');
@endphp

<fieldset class="card grid grid-cols-1 gap-6 p-6 sm:p-8">
    <legend class="sr-only">The role</legend>
    <h2 class="text-xl font-bold">The role</h2>
    <div>
        <label for="title" class="field-label">Job title</label>
        <input id="title" name="title" class="field" value="{{ $old('title', $job->title) }}" placeholder="e.g. Senior Flutter Developer" required maxlength="120">
        @error('title')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <label for="category" class="field-label">Category</label>
            <select id="category" name="category" class="field-select" required>
                @foreach (\App\Enums\JobCategory::cases() as $category)
                    <option value="{{ $category->value }}" @selected($old('category', $job->category?->value) === $category->value)>{{ $category->label() }}</option>
                @endforeach
            </select>
            @error('category')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="experience_level" class="field-label">Experience level</label>
            <select id="experience_level" name="experience_level" class="field-select" required>
                @foreach (\App\Enums\ExperienceLevel::cases() as $level)
                    <option value="{{ $level->value }}" @selected($old('experience_level', $job->experience_level?->value ?? 'senior') === $level->value)>{{ $level->label() }}</option>
                @endforeach
            </select>
            @error('experience_level')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="job_type" class="field-label">Job type</label>
            <select id="job_type" name="job_type" class="field-select" required>
                @foreach (\App\Enums\JobType::cases() as $type)
                    <option value="{{ $type->value }}" @selected($old('job_type', $job->job_type?->value) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            @error('job_type')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="work_mode" class="field-label">Work mode</label>
            <select id="work_mode" name="work_mode" class="field-select" required>
                @foreach (\App\Enums\WorkMode::cases() as $mode)
                    <option value="{{ $mode->value }}" @selected($old('work_mode', $job->work_mode?->value) === $mode->value)>{{ $mode->label() }}</option>
                @endforeach
            </select>
            @error('work_mode')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="location" class="field-label">Location</label>
            <input id="location" name="location" class="field" value="{{ $old('location', $job->location) }}" placeholder="e.g. Pune, India or Remote (India)" required maxlength="120">
            @error('location')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="experience" class="field-label">Years of experience <span class="font-normal text-ink-400">(optional)</span></label>
            <input id="experience" name="experience" class="field" value="{{ $old('experience', $job->experience) }}" placeholder="e.g. 5+ years" maxlength="40">
            @error('experience')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <label for="salary" class="field-label">Salary <span class="font-normal text-ink-400">(optional, but posts with pay get more applicants)</span></label>
        <input id="salary" name="salary" class="field" value="{{ $old('salary', $job->salary) }}" placeholder="e.g. ₹25–35 LPA or $120k–150k" maxlength="80">
        @error('salary')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description" class="field-label">Job description</label>
        <textarea id="description" name="description" rows="12" class="field" required minlength="150" maxlength="12000" placeholder="What the person will do, what you need, what you offer, and how your team works.">{{ $old('description', $job->description) }}</textarea>
        <p class="mt-1.5 text-xs text-ink-400">Plain text. Leave a blank line between paragraphs.</p>
        @error('description')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</fieldset>

<fieldset class="card mt-6 grid grid-cols-1 gap-6 p-6 sm:p-8">
    <legend class="sr-only">Company and applications</legend>
    <h2 class="text-xl font-bold">Company and applications</h2>
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <label for="company" class="field-label">Company name</label>
            <input id="company" name="company" class="field" value="{{ $old('company', $job->company) }}" required maxlength="120" autocomplete="organization">
            @error('company')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="company_website" class="field-label">Company website <span class="font-normal text-ink-400">(optional)</span></label>
            <input id="company_website" name="company_website" type="url" class="field" value="{{ $old('company_website', $job->company_website) }}" placeholder="https://" maxlength="255">
            @error('company_website')<p class="field-error">{{ $message }}</p>@enderror
        </div>
    </div>
    <div>
        <p class="field-label">How should candidates apply?</p>
        <div class="flex flex-wrap gap-3">
            <label class="filter-option rounded-full border border-ink-100 px-4"><input type="radio" name="apply_method" value="url" @checked($applyMethod === 'url') data-apply-method> On our website</label>
            <label class="filter-option rounded-full border border-ink-100 px-4"><input type="radio" name="apply_method" value="email" @checked($applyMethod === 'email') data-apply-method> By email</label>
        </div>
        @error('apply_method')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div data-apply-field="url" @class(['hidden' => $applyMethod !== 'url'])>
        <label for="apply_url" class="field-label">Application link</label>
        <input id="apply_url" name="apply_url" type="url" class="field" value="{{ $old('apply_url', $email ? null : $job->apply_url) }}" placeholder="https://careers.example.com/jobs/123" maxlength="500">
        @error('apply_url')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div data-apply-field="email" @class(['hidden' => $applyMethod !== 'email'])>
        <label for="apply_email" class="field-label">Application email</label>
        <input id="apply_email" name="apply_email" type="email" class="field" value="{{ $old('apply_email', $email) }}" placeholder="hiring@example.com" maxlength="190">
        @error('apply_email')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <label class="flex items-start gap-3 text-sm text-ink-600">
        <input type="checkbox" name="genuine" value="1" class="mt-1" @checked(old('genuine')) required>
        <span>I confirm this is a genuine, open vacancy and candidates will never be asked to pay a fee.</span>
    </label>
    @error('genuine')<p class="field-error -mt-4">{{ $message }}</p>@enderror
</fieldset>

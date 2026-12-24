{{-- Expects $value(field, default) and, for skills, $suggestedSkills. --}}
@php($selectedSkills = (array) $value('skills', []))
<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
        <label for="current_title" class="field-label">Current or most recent job title</label>
        <input id="current_title" name="current_title" class="field" value="{{ $value('current_title') }}" placeholder="e.g. Frontend Developer" required autofocus>
        @error('current_title')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="experience_years" class="field-label">Years of experience</label>
        <select id="experience_years" name="experience_years" class="field-select" required>
            <option value="">Select…</option>
            @foreach ([0 => 'Less than 1 year', 1 => '1 year', 2 => '2 years', 3 => '3 years', 5 => '4–5 years', 8 => '6–8 years', 10 => '9–12 years', 15 => '13+ years'] as $years => $label)
                <option value="{{ $years }}" @selected((string) $value('experience_years') === (string) $years)>{{ $label }}</option>
            @endforeach
        </select>
        @error('experience_years')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</div>

<fieldset>
    <legend class="field-label">Your skills</legend>
    <div class="flex flex-wrap gap-2">
        @foreach (collect($suggestedSkills)->merge($selectedSkills)->unique() as $skill)
            <label class="cursor-pointer">
                <input type="checkbox" name="skills[]" value="{{ $skill }}" class="peer sr-only" @checked(in_array($skill, $selectedSkills))>
                <span class="inline-block rounded-full border border-ink-200 px-3.5 py-1.5 text-sm font-medium text-ink-600 transition peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $skill }}</span>
            </label>
        @endforeach
    </div>
    <input name="other_skills" class="field mt-3" value="{{ old('other_skills') }}" placeholder="Other skills, comma separated">
    @error('skills')<p class="field-error">{{ $message }}</p>@enderror
</fieldset>

<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <fieldset>
        <legend class="field-label">Job type you want</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach (\App\Enums\JobType::cases() as $type)
                <label class="cursor-pointer">
                    <input type="radio" name="desired_job_type" value="{{ $type->value }}" class="peer sr-only" @checked($value('desired_job_type', 'full-time') === $type->value)>
                    <span class="block rounded-xl border border-ink-200 px-3 py-2.5 text-center text-sm font-medium transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $type->label() }}</span>
                </label>
            @endforeach
        </div>
        @error('desired_job_type')<p class="field-error">{{ $message }}</p>@enderror
    </fieldset>
    <fieldset>
        <legend class="field-label">Preferred work mode</legend>
        <div class="grid grid-cols-3 gap-2">
            @foreach (\App\Enums\WorkMode::cases() as $mode)
                <label class="cursor-pointer">
                    <input type="radio" name="work_mode_preference" value="{{ $mode->value }}" class="peer sr-only" @checked($value('work_mode_preference', 'remote') === $mode->value)>
                    <span class="block rounded-xl border border-ink-200 px-2 py-2.5 text-center text-sm font-medium transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $mode->label() }}</span>
                </label>
            @endforeach
        </div>
        @error('work_mode_preference')<p class="field-error">{{ $message }}</p>@enderror
    </fieldset>
</div>


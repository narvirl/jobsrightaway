{{-- Expects $value(field, default) and, for skills, $suggestedSkills. --}}
<div>
    <label for="linkedin_url" class="field-label">LinkedIn or portfolio URL <span class="font-normal text-ink-400">(optional)</span></label>
    <input id="linkedin_url" name="linkedin_url" type="url" class="field" value="{{ $value('linkedin_url') }}" placeholder="https://">
    @error('linkedin_url')<p class="field-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="summary" class="field-label">What are you looking for next? <span class="font-normal text-ink-400">(optional)</span></label>
    <textarea id="summary" name="summary" rows="4" maxlength="1000" class="field" placeholder="A sentence or two helps us pick better matches.">{{ $value('summary') }}</textarea>
    @error('summary')<p class="field-error">{{ $message }}</p>@enderror
</div>
<fieldset>
    <legend class="field-label">Email me matching jobs</legend>
    <div class="grid grid-cols-3 gap-2">
        @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'never' => 'Don’t email me'] as $frequency => $label)
            <label class="cursor-pointer">
                <input type="radio" name="alert_frequency" value="{{ $frequency }}" class="peer sr-only" @checked($value('alert_frequency', 'weekly') === $frequency)>
                <span class="block rounded-xl border border-ink-200 px-2 py-2.5 text-center text-sm font-medium transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $label }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
<label class="flex gap-3 rounded-2xl bg-ink-50 p-4 text-sm">
    <input type="checkbox" name="alerts_consent" value="1" class="mt-0.5 size-4 shrink-0 accent-brand-600" @checked($value('alerts_consent'))>
    <span>Yes, email me job alerts matching my profile. I can unsubscribe at any time.</span>
</label>
@error('alerts_consent')<p class="field-error">Please tick this box to receive alerts, or choose “Don’t email me”.</p>@enderror

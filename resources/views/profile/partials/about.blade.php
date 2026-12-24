{{-- Expects $value(field, default) and, for skills, $suggestedSkills. --}}
<div>
    <label for="full_name" class="field-label">Full name</label>
    <input id="full_name" name="full_name" class="field" value="{{ $value('full_name') }}" autocomplete="name" required autofocus>
    @error('full_name')<p class="field-error">{{ $message }}</p>@enderror
</div>
<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div>
        <label for="email" class="field-label">Email</label>
        <input id="email" name="email" type="email" class="field read-only:bg-ink-50 read-only:text-ink-500" value="{{ auth()->user()?->email ?? $value('email') }}" autocomplete="email" required @readonly(auth()->check())>
        @auth<p class="mt-1.5 text-xs text-ink-400">Your account email</p>@endauth
        @error('email')<p class="field-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="phone" class="field-label">Phone <span class="font-normal text-ink-400">(optional)</span></label>
        <input id="phone" name="phone" type="tel" class="field" value="{{ $value('phone') }}" autocomplete="tel">
        @error('phone')<p class="field-error">{{ $message }}</p>@enderror
    </div>
</div>
<div>
    <label for="city" class="field-label">City you live in</label>
    <input id="city" name="city" class="field" value="{{ $value('city') }}" autocomplete="address-level2" required>
    @error('city')<p class="field-error">{{ $message }}</p>@enderror
</div>


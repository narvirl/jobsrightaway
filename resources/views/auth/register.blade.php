<x-auth-shell title="Create your account" subtitle="Takes 20 seconds. Fill in your profile once and reuse it for every job.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <div>
            <label for="name" class="field-label">Full name</label>
            <input id="name" name="name" value="{{ old('name') }}" class="field" autocomplete="name" required autofocus>
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email" required>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">Password</label>
                <input id="password" name="password" type="password" class="field" autocomplete="new-password" required>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password" required>
            </div>
        </div>
        <p class="text-xs text-ink-400">By creating an account you agree to our <a href="{{ route('privacy') }}" class="underline">privacy policy</a>.</p>
        <button class="btn-primary w-full py-3 text-base">Create account</button>
    </form>
    <p class="mt-8 text-center text-sm text-ink-500">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">Sign in</a></p>
</x-auth-shell>

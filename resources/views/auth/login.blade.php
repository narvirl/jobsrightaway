<x-auth-shell title="Welcome back" subtitle="Sign in to apply faster and see your saved jobs.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email" required autofocus>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="field-label">Password</label>
                <a href="{{ route('password.request') }}" class="mb-1.5 text-xs font-semibold text-brand-600 hover:underline">Forgot password?</a>
            </div>
            <input id="password" name="password" type="password" class="field" autocomplete="current-password" required>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <label class="flex items-center gap-2.5 text-sm text-ink-600">
            <input type="checkbox" name="remember" value="1" class="size-4 accent-brand-600" checked> Keep me signed in
        </label>
        <button class="btn-primary w-full py-3 text-base">Sign in</button>
    </form>
    <p class="mt-8 text-center text-sm text-ink-500">New here? <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:underline">Create a free account</a></p>
</x-auth-shell>

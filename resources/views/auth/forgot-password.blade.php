<x-auth-shell title="Reset your password" subtitle="We’ll email you a link to choose a new one.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email" required autofocus>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button class="btn-primary w-full py-3 text-base">Send reset link</button>
    </form>
    <p class="mt-8 text-center text-sm text-ink-500"><a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:underline">← Back to sign in</a></p>
</x-auth-shell>

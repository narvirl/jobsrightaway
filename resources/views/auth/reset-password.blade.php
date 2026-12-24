<x-auth-shell title="Choose a new password">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="field-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" class="field" autocomplete="email" required>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="field-label">New password</label>
                <input id="password" name="password" type="password" class="field" autocomplete="new-password" required autofocus>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Confirm</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password" required>
            </div>
        </div>
        <button class="btn-primary w-full py-3 text-base">Update password</button>
    </form>
</x-auth-shell>

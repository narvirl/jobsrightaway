<x-account-shell title="Settings" :subtitle="auth()->user()->email">
    <section class="card p-6 sm:p-8">
        <h2 class="text-lg font-extrabold">Change password</h2>
        <form method="POST" action="{{ route('account.password') }}" class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-3">
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="field-label">Current password</label>
                <input id="current_password" name="current_password" type="password" class="field" autocomplete="current-password" required>
                @error('current_password', 'updatePassword')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="field-label">New password</label>
                <input id="password" name="password" type="password" class="field" autocomplete="new-password" required>
                @error('password', 'updatePassword')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password" required>
            </div>
            <div class="sm:col-span-3"><button class="btn-dark">Update password</button></div>
        </form>
    </section>

    <section class="card mt-6 border-red-100 p-6 sm:p-8">
        <h2 class="text-lg font-extrabold text-red-700">Delete account</h2>
        <p class="mt-2 text-sm text-ink-500">Permanently deletes your account, profile, saved jobs and application history. This can’t be undone.</p>
        <form method="POST" action="{{ route('account.destroy') }}" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-start" onsubmit="return confirm('Delete your account permanently?')">
            @csrf
            @method('DELETE')
            <div class="sm:w-72">
                <label for="delete_password" class="sr-only">Password</label>
                <input id="delete_password" name="password" type="password" class="field" placeholder="Your password" autocomplete="current-password" required>
                @error('password', 'deleteAccount')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn border border-red-200 bg-white py-3 text-red-700 hover:bg-red-50">Delete my account</button>
        </form>
    </section>
</x-account-shell>

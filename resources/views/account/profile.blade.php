@php
    $value = fn (string $field, $default = null) => old($field, $profile->{$field} ?? $default);
@endphp

<x-account-shell title="My profile" subtitle="Saved once, used for every job you apply to">
    <form method="POST" action="{{ route('account.profile.update') }}" class="space-y-6" novalidate>
        @csrf
        @method('PUT')

        <section class="card space-y-6 p-6 sm:p-8">
            <h2 class="text-lg font-extrabold">About you</h2>
            @include('profile.partials.about')
        </section>

        <section class="card space-y-6 p-6 sm:p-8">
            <h2 class="text-lg font-extrabold">Experience & preferences</h2>
            @include('profile.partials.experience')
        </section>

        <section id="alerts" class="card scroll-mt-24 space-y-6 p-6 sm:p-8">
            <h2 class="text-lg font-extrabold">Links & job alerts</h2>
            @include('profile.partials.alerts')
        </section>

        <div class="sticky bottom-4 z-20 flex items-center justify-between gap-4 rounded-2xl border border-ink-100 bg-white/95 p-4 shadow-lift backdrop-blur">
            <p class="text-sm text-ink-500">Changes apply to your next application and alerts.</p>
            <button class="btn-primary px-8 py-3">Save profile</button>
        </div>
    </form>
</x-account-shell>

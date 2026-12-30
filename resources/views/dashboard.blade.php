<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __($roleTitle) }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Hello, :name', ['name' => $user->name]) }}</h1>
            </div>
            <a href="{{ route('profile.edit') }}" class="rounded-xl border border-[#d6d2c8] bg-white px-4 py-2 text-sm font-semibold text-[#123f42] transition hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                {{ __('Account settings') }}
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />
        @include("dashboard.{$user->role}")
        <a href="{{ route('privacy') }}" class="mt-8 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Review the Privacy Notice') }}</a>
    </div>
</x-app-layout>

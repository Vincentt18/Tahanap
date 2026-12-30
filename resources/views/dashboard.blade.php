<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="eyebrow">{{ __($roleTitle) }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Hello, :name', ['name' => $user->name]) }}</h1>
            </div>
            <a href="{{ route('profile.edit') }}" class="btn btn-secondary btn-small">
                {{ __('Account settings') }}
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />
        @include("dashboard.{$user->role}")
        <a href="{{ route('privacy') }}" class="link mt-8 inline-block">{{ __('Review the Privacy Notice') }}</a>
    </div>
</x-app-layout>

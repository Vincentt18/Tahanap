<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Saved places') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Your favorites') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @if ($listings->isNotEmpty())
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($listings as $listing)
                    @include('listings.card', ['listing' => $listing])
                @endforeach
            </div>
            <div class="mt-6">{{ $listings->links() }}</div>
        @else
            <x-empty-state icon="heart" :title="__('No favorites saved yet.')" :text="__('Save a place while browsing to keep it close at hand.')" :href="route('listings.search')" :action="__('Browse rooms')" />
        @endif
    </div>
</x-app-layout>

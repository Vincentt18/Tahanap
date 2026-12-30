<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Saved places') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Saved searches') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <p class="mb-5 text-sm leading-6 text-[#52676a]">{{ __('We check these every morning and email you when a new place matches.') }}</p>

        @forelse ($savedSearches as $savedSearch)
            @php($filters = $savedSearch->filters)
            @php($hasMissingPlace = isset($filters['reference_point_id']) && ! $referencePoints->has($filters['reference_point_id']))
            <article class="mb-3 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                <div class="min-w-0">
                    <h2 class="break-words font-bold text-[#123f42]">{{ $savedSearch->name }}</h2>
                    @if ($hasMissingPlace)
                        <p class="mt-1 text-sm text-[#8b3c2c]">{{ __('The reference place for this search is no longer available, so alerts are paused.') }}</p>
                    @elseif (isset($filters['reference_point_id']))
                        <p class="mt-1 text-sm text-[#52676a]">{{ __('Near :place', ['place' => $referencePoints[$filters['reference_point_id']]]) }}</p>
                    @endif
                    @if (isset($filters['max_rent']))
                        <p class="mt-1 text-sm text-[#52676a]">{{ __('Up to ₱:amount per month', ['amount' => number_format((int) $filters['max_rent'])]) }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-4">
                    @unless ($hasMissingPlace)
                        <a href="{{ route('listings.search', $filters) }}" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('View results') }}</a>
                    @endunless
                    <form method="POST" action="{{ route('tenant.saved-searches.destroy', $savedSearch) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm font-semibold text-[#8b3c2c] underline underline-offset-2">{{ __('Remove') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-[#123f42]">{{ __('No saved searches yet.') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Search for a room, then choose “Save this search” to get alerts.') }}</p>
                <a href="{{ route('listings.search') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Find a room') }}</a>
            </div>
        @endforelse
    </div>
</x-app-layout>

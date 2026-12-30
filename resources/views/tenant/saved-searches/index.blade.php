<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Saved places') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Saved searches') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <p class="mb-5 text-sm leading-6 text-muted">{{ __('We check these every morning and email you when a new place matches.') }}</p>

        @forelse ($savedSearches as $savedSearch)
            @php($filters = $savedSearch->filters)
            @php($hasMissingPlace = isset($filters['reference_point_id']) && ! $referencePoints->has($filters['reference_point_id']))
            <article class="mb-3 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-white p-5 shadow-sm">
                <div class="min-w-0">
                    <h2 class="break-words font-bold text-brand">{{ $savedSearch->name }}</h2>
                    @if ($hasMissingPlace)
                        <p class="mt-1 text-sm text-danger">{{ __('The reference place for this search is no longer available, so alerts are paused.') }}</p>
                    @elseif (isset($filters['reference_point_id']))
                        <p class="mt-1 text-sm text-muted">{{ __('Near :place', ['place' => $referencePoints[$filters['reference_point_id']]]) }}</p>
                    @endif
                    @if (isset($filters['max_rent']))
                        <p class="mt-1 text-sm text-muted">{{ __('Up to ₱:amount per month', ['amount' => number_format((int) $filters['max_rent'])]) }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-4">
                    @unless ($hasMissingPlace)
                        <a href="{{ route('listings.search', $filters) }}" class="btn btn-secondary btn-small">{{ __('View results') }}</a>
                    @endunless
                    <form method="POST" action="{{ route('tenant.saved-searches.destroy', $savedSearch) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm font-semibold text-danger underline underline-offset-2">{{ __('Remove') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <x-empty-state icon="bell" :title="__('No saved searches yet.')" :text="__('Search for a room, then choose “Save this search” to get alerts.')" :href="route('listings.search')" :action="__('Find a room')" />
        @endforelse
    </div>
</x-app-layout>

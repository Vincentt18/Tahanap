<x-public-layout
    :title="__('Search boarding houses')"
    :canonical="route('listings.search', $listings->currentPage() > 1 ? ['page' => $listings->currentPage()] : [])"
    :indexable="collect(request()->query())->except('page')->isEmpty()"
>
    <section class="border-b border-[#e7e2d7] bg-[#fffefa]">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Find your place') }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Rooms near your school or work') }}</h1>
            <p class="mt-2 text-sm text-[#52676a]">{{ __('Walking times follow real streets and paths. Times marked approximate are estimated from straight-line distance.') }}</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl grid-cols-1 gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[17rem_minmax(0,1fr)] lg:px-8">
        <div x-data="{}" @keydown.escape.window="if ($refs.mobileFilters.open) $refs.mobileFilters.close()" class="lg:hidden">
            <button type="button" aria-haspopup="dialog" @click="$refs.mobileFilters.showModal()" class="w-full rounded-2xl border border-[#e7e2d7] bg-white px-5 py-4 text-left text-sm font-semibold text-[#123f42] shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                {{ __('Open filters') }}@if ($filterTags !== []) ({{ count($filterTags) }})@endif
            </button>
            <dialog x-ref="mobileFilters" aria-labelledby="mobile-filters-heading" @cancel.prevent="$refs.mobileFilters.close()" @click.self="$refs.mobileFilters.close()" class="fixed inset-0 m-0 h-dvh w-screen max-h-none max-w-none bg-transparent p-0 backdrop:bg-[#17383a]/55">
                <section class="absolute inset-x-0 bottom-0 max-h-[88dvh] overflow-y-auto rounded-t-3xl bg-white p-5 pb-8 shadow-2xl">
                    <div class="sticky top-0 z-10 -mx-5 -mt-5 mb-4 flex items-center justify-between border-b border-[#eeeae2] bg-white px-5 py-4">
                        <h2 id="mobile-filters-heading" class="text-lg font-bold text-[#123f42]">{{ __('Filters') }}</h2>
                        <button type="button" @click="$refs.mobileFilters.close()" class="rounded-xl border border-[#d6d2c8] px-3 py-2 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Close') }}</button>
                    </div>
                    @include('listings.filters-form', ['idPrefix' => 'mobile-'])
                </section>
            </dialog>
        </div>

        <aside class="hidden h-fit rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm lg:sticky lg:top-4 lg:block">
            <h2 class="text-lg font-bold text-[#123f42]">{{ __('Filters') }}</h2>
            @include('listings.filters-form', ['idPrefix' => 'desktop-'])
        </aside>

        <section aria-labelledby="results-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="results-heading" class="text-xl font-bold text-[#123f42]">{{ trans_choice(':count place to explore|:count places to explore', $listings->total()) }}</h2>
                    @if ($referencePoint)
                        <p class="mt-1 text-sm text-[#52676a]">{{ __('Near :place', ['place' => $referencePoint->name]) }}</p>
                        @if ($listings->contains('has_walking_route', true))
                            <p class="mt-1 text-xs text-[#52676a]">{{ __('Walking routes: © OpenStreetMap contributors, routing by FOSSGIS.') }} <a href="https://www.openstreetmap.org/fixthemap" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2">{{ __('Fix the map') }}</a></p>
                        @endif
                    @endif
                </div>
            </div>

            @if ($filterTags !== [])
                <ul class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('Active filters') }}">
                    @foreach ($filterTags as $tag)
                        <li class="max-w-full">
                            <a href="{{ route('listings.search', $tag['query']) }}" aria-label="{{ __('Remove filter: :filter', ['filter' => $tag['label']]) }}" class="inline-flex max-w-full items-center gap-2 rounded-full border border-[#123f42] bg-white px-4 py-2 text-sm font-semibold text-[#123f42] hover:bg-[#eaf2ef] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                                <span class="truncate">{{ $tag['label'] }}</span>
                                <x-icon name="close" class="h-4 w-4" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @auth
                @if (auth()->user()->role === 'tenant')
                    @include('listings.save-search')
                @endif
            @endauth

            <div class="mt-4 flex gap-2 lg:hidden" role="group" aria-label="{{ __('Search result view') }}">
                <button type="button" data-map-view-button="list" aria-pressed="true" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] aria-pressed:border-[#123f42] aria-pressed:bg-[#123f42] aria-pressed:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('List') }}</button>
                <button type="button" data-map-view-button="map" aria-pressed="false" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] aria-pressed:border-[#123f42] aria-pressed:bg-[#123f42] aria-pressed:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Map') }}</button>
            </div>

            <div class="mt-4 grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div data-map-view-panel="list" class="space-y-5 lg:block">
                    @if ($listings->isNotEmpty())
                        <div class="grid gap-5 sm:grid-cols-2">
                            @foreach ($listings as $listing)
                                @include('listings.card', ['listing' => $listing])
                            @endforeach
                        </div>
                        <div>{{ $listings->links() }}</div>
                    @else
                        <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                            <p class="text-lg font-semibold text-[#123f42]">{{ __('No places matched these filters yet.') }}</p>
                            <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Try a wider rent range, another reference point, or fewer filters.') }}</p>
                            <a href="{{ route('listings.search') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Clear filters') }}</a>
                        </div>
                    @endif
                </div>

                <aside data-map-view-panel="map" class="hidden lg:block">
                    @if ($mapListings->isNotEmpty())
                        <div
                            data-listing-map
                            data-listings="{{ json_encode($mapListings, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                            role="region"
                            aria-label="{{ __('Map of matching boarding houses') }}"
                            class="relative h-[24rem] overflow-hidden rounded-3xl border border-[#e7e2d7] bg-[#eaf2ef] lg:sticky lg:top-4"
                        >
                            <p data-map-status role="status" class="absolute left-3 right-3 top-3 z-[1000] rounded-xl bg-white px-3 py-2 text-xs text-[#52676a] shadow">{{ __('Loading OpenStreetMap tiles…') }}</p>
                        </div>
                        <p class="mt-2 text-xs leading-5 text-[#52676a]">
                            @if (! $canSeeExactLocation)
                                {{ __('Pins show approximate areas. Map tiles © OpenStreetMap contributors.') }}
                            @else
                                {{ __('Map tiles © OpenStreetMap contributors.') }}
                            @endif
                        </p>
                    @else
                        <div class="flex h-[24rem] items-center justify-center rounded-3xl border border-dashed border-[#cfc9bc] bg-white p-6 text-center">
                            <p class="text-sm leading-6 text-[#52676a]">{{ __('A map will appear when listings match your filters.') }}</p>
                        </div>
                    @endif
                </aside>
            </div>
        </section>
    </div>
</x-public-layout>

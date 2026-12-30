<x-public-layout
    :title="__('Search boarding houses')"
    :canonical="route('listings.search', $listings->currentPage() > 1 ? ['page' => $listings->currentPage()] : [])"
    :indexable="collect(request()->query())->except('page')->isEmpty()"
>
    <section class="border-b border-line bg-paper">
        <div class="mx-auto max-w-[90rem] px-4 py-6 sm:px-6 lg:px-8">
            <p class="eyebrow">{{ __('Find your place') }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-brand">{{ __('Rooms near your school or work') }}</h1>
            <p class="mt-2 text-sm text-muted">{{ __('Walking times follow real streets and paths. Times marked approximate are estimated from straight-line distance.') }}</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-[90rem] grid-cols-1 gap-6 px-4 py-6 sm:px-6 lg:px-8">
        <div x-data="{}" @keydown.escape.window="if ($refs.mobileFilters.open) $refs.mobileFilters.close()" class="lg:hidden">
            <button type="button" aria-haspopup="dialog" @click="$refs.mobileFilters.showModal()" class="btn btn-secondary w-full">
                <x-icon name="filter" />{{ __('Open filters') }}@if ($filterTags !== []) ({{ count($filterTags) }})@endif
            </button>
            <dialog x-ref="mobileFilters" aria-labelledby="mobile-filters-heading" @cancel.prevent="$refs.mobileFilters.close()" @click.self="$refs.mobileFilters.close()" class="bottom-sheet fixed inset-0 m-0 h-dvh w-screen max-h-none max-w-none bg-transparent p-0 backdrop:bg-ink/55">
                <section class="absolute inset-x-0 bottom-0 max-h-[88dvh] overflow-y-auto rounded-t-2xl bg-white p-5 pb-8 shadow-2xl">
                    <div class="sticky top-0 z-10 -mx-5 -mt-5 mb-4 flex items-center justify-between border-b border-line-soft bg-white px-5 py-4">
                        <h2 id="mobile-filters-heading" class="text-lg font-bold text-brand">{{ __('Filters') }}</h2>
                        <button type="button" @click="$refs.mobileFilters.close()" class="btn btn-secondary btn-small">{{ __('Close') }}</button>
                    </div>
                    @include('listings.filters-form', ['idPrefix' => 'mobile-', 'isBar' => false])
                </section>
            </dialog>
        </div>

        <section class="relative z-20 hidden rounded-2xl border border-line bg-white p-4 shadow-sm lg:block" aria-label="{{ __('Filters') }}">
            @include('listings.filters-form', ['idPrefix' => 'desktop-', 'isBar' => true])
        </section>

        <section aria-labelledby="results-heading">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="results-heading" class="text-xl font-bold text-brand">{{ trans_choice(':count place to explore|:count places to explore', $listings->total()) }}</h2>
                    @if ($referencePoint)
                        <p class="mt-1 text-sm text-muted">{{ __('Near :place', ['place' => $referencePoint->name]) }}</p>
                        @if ($listings->contains('has_walking_route', true))
                            <p class="mt-1 text-xs text-muted">{{ __('Walking routes: © OpenStreetMap contributors, routing by FOSSGIS.') }} <a href="https://www.openstreetmap.org/fixthemap" target="_blank" rel="noopener noreferrer" class="underline underline-offset-2">{{ __('Fix the map') }}</a></p>
                        @endif
                    @endif
                </div>
            </div>

            @if ($filterTags !== [])
                <ul class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('Active filters') }}">
                    @foreach ($filterTags as $tag)
                        <li class="max-w-full">
                            <a href="{{ route('listings.search', $tag['query']) }}" aria-label="{{ __('Remove filter: :filter', ['filter' => $tag['label']]) }}" class="inline-flex max-w-full items-center gap-2 rounded-full border border-brand bg-white px-4 py-2 text-sm font-semibold text-brand hover:bg-brand-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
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
                <button type="button" data-map-view-button="list" aria-pressed="true" class="rounded-xl border border-field px-4 py-2 text-sm font-semibold text-brand aria-pressed:border-brand aria-pressed:bg-brand aria-pressed:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('List') }}</button>
                <button type="button" data-map-view-button="map" aria-pressed="false" class="rounded-xl border border-field px-4 py-2 text-sm font-semibold text-brand aria-pressed:border-brand aria-pressed:bg-brand aria-pressed:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Map') }}</button>
            </div>

            <div class="mt-4 grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.85fr)]">
                <div data-map-view-panel="list" class="space-y-5 lg:block">
                    @if ($listings->isNotEmpty())
                        <div class="grid gap-5 sm:grid-cols-2">
                            @foreach ($listings as $listing)
                                @include('listings.card', ['listing' => $listing])
                            @endforeach
                        </div>
                        <div>{{ $listings->links() }}</div>
                    @else
                        <x-empty-state icon="search" heading="h3" :title="__('No places matched these filters yet.')" :text="__('Try a wider rent range, another reference point, or fewer filters.')" :href="route('listings.search')" :action="__('Clear filters')" />
                    @endif
                </div>

                <aside data-map-view-panel="map" class="hidden lg:block">
                    <div class="lg:sticky lg:top-4">
                        @if ($mapListings->isNotEmpty())
                            <div
                                data-listing-map
                                data-listings="{{ json_encode($mapListings, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                                role="region"
                                aria-label="{{ __('Map of matching boarding houses') }}"
                                class="relative h-[28rem] lg:h-[calc(100vh-5rem)] overflow-hidden rounded-2xl border border-line bg-brand-soft"
                            >
                                <p data-map-status role="status" class="absolute left-3 right-3 top-3 z-[1000] rounded-xl bg-white px-3 py-2 text-xs text-muted shadow">{{ __('Loading OpenStreetMap tiles…') }}</p>
                            </div>
                            <p class="mt-2 text-xs leading-5 text-muted">
                                @if (! $canSeeExactLocation)
                                    {{ __('Pins show approximate areas. Map tiles © OpenStreetMap contributors.') }}
                                @else
                                    {{ __('Map tiles © OpenStreetMap contributors.') }}
                                @endif
                            </p>
                        @else
                            <div class="flex h-[24rem] items-center justify-center rounded-2xl border border-dashed border-field bg-white p-6 text-center">
                                <p class="text-sm leading-6 text-muted">{{ __('A map will appear when listings match your filters.') }}</p>
                            </div>
                        @endif
                    </div>
                </aside>
            </div>
        </section>
    </div>
</x-public-layout>

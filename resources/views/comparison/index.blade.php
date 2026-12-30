<x-public-layout :title="__('Compare boarding houses')" :indexable="false">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-7">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Side by side') }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Compare listings') }}</h1>
            <p class="mt-2 text-sm text-[#52676a]">{{ __('Compare up to three approved places at a time.') }}</p>
        </header>

        @error('comparison')
            <div role="alert" class="mb-6 rounded-2xl border border-[#e2b9ae] bg-[#fff0ec] px-4 py-3 text-sm text-[#8b3c2c]">{{ $message }}</div>
        @enderror

        @if ($listings->isNotEmpty())
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($listings as $listing)
                    <article class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                        @if ($listing->photos->isNotEmpty())
                            <img src="{{ $listing->photos->first()->thumbnailUrl() }}" loading="lazy" alt="{{ $listing->photos->first()->alt_text ?? $listing->title }}" class="aspect-[16/10] w-full rounded-2xl object-cover">
                        @else
                            <div class="flex aspect-[16/10] items-center justify-center rounded-2xl bg-[#eaf2ef] text-4xl font-semibold text-[#123f42]/30" aria-hidden="true">T.</div>
                        @endif

                        <h2 class="mt-4 text-lg font-bold text-[#123f42]">
                            <a href="{{ route('listings.show', $listing->slug) }}" class="underline decoration-[#c57d2a] underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ $listing->title }}</a>
                        </h2>
                        <p class="mt-1 text-sm text-[#52676a]">{{ $listing->neighborhood }}</p>
                        @if ($listing->landlord->isVerifiedLandlord())
                            <x-verified-badge class="mt-2" />
                        @endif
                        @if ($listing->reviews_count > 0)
                            <x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" class="mt-2 block" />
                        @endif

                        <dl class="mt-5 space-y-4 text-sm">
                            <div>
                                <dt class="font-semibold text-[#123f42]">{{ __('Monthly rent') }}</dt>
                                <dd class="mt-1 text-[#40575a]">
                                    @if ($listing->minimum_rent !== null)
                                        ₱{{ number_format($listing->minimum_rent) }}–₱{{ number_format($listing->maximum_rent) }}
                                    @else
                                        {{ __('Contact the landlord') }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">{{ __('Lowest move-in cost') }}</dt>
                                <dd class="mt-1 text-[#40575a]">
                                    @if ($listing->rooms->isNotEmpty())
                                        ₱{{ number_format($listing->rooms->min(fn ($room) => $room->moveInCost())) }}
                                    @else
                                        {{ __('Contact the landlord') }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">{{ __('Rooms') }}</dt>
                                <dd class="mt-1 text-[#40575a]">{{ __(':count listed', ['count' => $listing->rooms->count()]) }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">{{ __('Room types') }}</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->rooms->pluck('room_type')->unique()->map(fn ($type) => __(ucfirst($type)))->join(', ') ?: __('Not listed') }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">{{ __('Availability') }}</dt>
                                <dd class="mt-1 text-[#40575a]">
                                    @if ($nextOpening = $listing->nextOpening())
                                        {{ __('Available from :date', ['date' => $nextOpening->format('M j, Y')]) }}
                                    @elseif ($listing->rooms->contains(fn ($room) => $room->isAvailable()))
                                        {{ __('Available rooms') }}@if ($listing->freeBedCount() > 0) · {{ trans_choice(':count bed left|:count beds left', $listing->freeBedCount()) }}@endif
                                    @else
                                        {{ __('No rooms currently available') }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">{{ __('Utilities') }}</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->amenities->where('category', 'utility')->pluck('name')->map(fn ($name) => __($name))->join(', ') ?: __('Not listed') }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">{{ __('Neighborhood') }}</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->neighborhood }}</dd>
                            </div>
                        </dl>

                        <form method="POST" action="{{ route('comparison.destroy', $listing) }}" class="mt-6 border-t border-[#eeeae2] pt-4">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-semibold text-[#8b3c2c] underline decoration-[#e2b9ae] underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Remove from comparison') }}</button>
                        </form>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-[#123f42]">{{ __('Choose a few places to compare.') }}</h2>
                <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Add listings from search results or a listing detail page. You can compare up to three.') }}</p>
                <a href="{{ route('listings.search') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Find listings') }}</a>
            </div>
        @endif
    </div>
</x-public-layout>

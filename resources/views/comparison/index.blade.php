<x-public-layout :title="__('Compare boarding houses')" :indexable="false">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-7">
            <p class="eyebrow">{{ __('Side by side') }}</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-brand">{{ __('Compare listings') }}</h1>
            <p class="mt-2 text-sm text-muted">{{ __('Compare up to three approved places at a time.') }}</p>
        </header>

        @error('comparison')
            <div role="alert" class="mb-6 rounded-2xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger">{{ $message }}</div>
        @enderror

        @if ($listings->isNotEmpty())
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($listings as $listing)
                    <article class="rounded-2xl border border-line bg-white p-5 shadow-sm">
                        @if ($listing->photos->isNotEmpty())
                            <img src="{{ $listing->photos->first()->thumbnailUrl() }}" loading="lazy" alt="{{ $listing->photos->first()->alt_text ?? $listing->title }}" class="aspect-[16/10] w-full rounded-2xl object-cover">
                        @else
                            <div class="grid aspect-[16/10] place-items-center rounded-2xl bg-brand-soft text-body"><x-icon name="camera" class="h-8 w-8" /></div>
                        @endif

                        <h2 class="mt-4 text-lg font-bold text-brand">
                            <a href="{{ route('listings.show', $listing->slug) }}" class="underline decoration-gold underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ $listing->title }}</a>
                        </h2>
                        <p class="mt-1 text-sm text-muted">{{ $listing->neighborhood }}</p>
                        @if ($listing->landlord->isVerifiedLandlord())
                            <x-verified-badge class="mt-2" />
                        @endif
                        @if ($listing->reviews_count > 0)
                            <x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" class="mt-2 block" />
                        @endif

                        <dl class="mt-5 space-y-4 text-sm">
                            <div>
                                <dt class="font-semibold text-brand">{{ __('Monthly rent') }}</dt>
                                <dd class="mt-1 text-body">
                                    @if ($listing->minimum_rent !== null)
                                        ₱{{ number_format($listing->minimum_rent) }}–₱{{ number_format($listing->maximum_rent) }}
                                    @else
                                        {{ __('Contact the landlord') }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-brand">{{ __('Lowest move-in cost') }}</dt>
                                <dd class="mt-1 text-body">
                                    @if ($listing->rooms->isNotEmpty())
                                        ₱{{ number_format($listing->rooms->min(fn ($room) => $room->moveInCost())) }}
                                    @else
                                        {{ __('Contact the landlord') }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-brand">{{ __('Rooms') }}</dt>
                                <dd class="mt-1 text-body">{{ __(':count listed', ['count' => $listing->rooms->count()]) }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-brand">{{ __('Room types') }}</dt>
                                <dd class="mt-1 text-body">{{ $listing->rooms->pluck('room_type')->unique()->map(fn ($type) => __(ucfirst($type)))->join(', ') ?: __('Not listed') }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-brand">{{ __('Availability') }}</dt>
                                <dd class="mt-1 text-body">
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
                                <dt class="font-semibold text-brand">{{ __('House rules') }}</dt>
                                @php($roomsByRules = $listing->rooms->groupBy(fn ($room) => implode(' · ', $room->allRules())))
                                @forelse ($roomsByRules as $rules => $rooms)
                                    <dd class="mt-1 break-words text-body">@if ($roomsByRules->count() > 1)<span class="font-medium text-brand">{{ $rooms->pluck('name')->unique()->join(', ') }}:</span> @endif{{ $rules }}</dd>
                                @empty
                                    <dd class="mt-1 text-body">{{ __('Not listed') }}</dd>
                                @endforelse
                            </div>
                            <div>
                                <dt class="font-semibold text-brand">{{ __('Utilities') }}</dt>
                                <dd class="mt-1 text-body">{{ $listing->amenities->where('category', 'utility')->pluck('name')->map(fn ($name) => __($name))->join(', ') ?: __('Not listed') }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-brand">{{ __('Neighborhood') }}</dt>
                                <dd class="mt-1 text-body">{{ $listing->neighborhood }}</dd>
                            </div>
                        </dl>

                        <form method="POST" action="{{ route('comparison.destroy', $listing) }}" class="mt-6 border-t border-line-soft pt-4">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-semibold text-danger underline decoration-danger-line underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Remove from comparison') }}</button>
                        </form>
                    </article>
                @endforeach
            </div>
        @else
            <x-empty-state icon="home" :title="__('Choose a few places to compare.')" :text="__('Add listings from search results or a listing detail page. You can compare up to three.')" :href="route('listings.search')" :action="__('Find listings')" />
        @endif
    </div>
</x-public-layout>

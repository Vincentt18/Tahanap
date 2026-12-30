<article data-animate-card data-listing-id="{{ $listing->id }}" class="group relative overflow-hidden rounded-3xl border border-[#e7e2d7] bg-white shadow-sm transition-shadow duration-200 hover:shadow-lg">
    <a href="{{ route('listings.show', $listing->slug) }}" class="block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#c57d2a]">
        @if ($listing->photos->isNotEmpty())
            <img src="{{ $listing->photos->first()->thumbnailUrl() }}" loading="lazy" alt="{{ $listing->photos->first()->alt_text ?? $listing->title }}" class="aspect-[16/10] w-full object-cover">
        @else
            <div class="flex aspect-[16/10] flex-col items-center justify-center gap-2 bg-[#eaf2ef] text-sm font-semibold text-[#40575a]">
                <x-icon name="camera" class="h-8 w-8" />
                {{ __('No photos yet') }}
            </div>
        @endif
        <div class="p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold text-[#123f42] group-hover:underline decoration-[#c57d2a] underline-offset-4">{{ $listing->title }}</h3>
                    <p class="mt-1 text-sm text-[#52676a]">{{ $listing->neighborhood }}</p>
                    @if ($listing->landlord->isVerifiedLandlord())
                        <x-verified-badge class="mt-2" />
                    @endif
                </div>
            </div>
            @php($minimumRent = $listing->minimum_rent ?? $listing->rooms->min('monthly_rent'))
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                <p class="text-xl font-bold text-[#123f42]">₱{{ number_format($minimumRent) }}<span class="text-sm font-medium text-[#52676a]"> / {{ __('month') }}</span></p>
                @if (isset($listing->walking_minutes))
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#edf4ef] px-3 py-1 text-sm font-semibold text-[#24543e]"><x-icon name="walk" class="h-4 w-4" />{{ $listing->has_walking_route ? __(':count min walk', ['count' => $listing->walking_minutes]) : __(':count min · approximate', ['count' => $listing->walking_minutes]) }}</span>
                @endif
            </div>
            @if ($listing->reviews_count > 0)
                <x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" class="mt-2 block" />
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($listing->amenities->whereIn('slug', ['water', 'electricity', 'wi-fi'])->take(3) as $amenity)
                    <span class="rounded-full bg-[#f7f5ef] px-3 py-1 text-xs font-medium text-[#40575a]">{{ __($amenity->name) }}</span>
                @endforeach
                <span class="rounded-full bg-[#f7f5ef] px-3 py-1 text-xs font-medium text-[#40575a]">{{ trans_choice(':count room|:count rooms', $listing->rooms->count()) }}</span>
                @if ($listing->freeBedCount() > 0)
                    <span class="rounded-full bg-[#edf4ef] px-3 py-1 text-xs font-semibold text-[#24543e]">{{ trans_choice(':count bed left|:count beds left', $listing->freeBedCount()) }}</span>
                @endif
                @if ($nextOpening = $listing->nextOpening())
                    <span class="rounded-full bg-[#fbf4e8] px-3 py-1 text-xs font-semibold text-[#76501d]">{{ __('Available from :date', ['date' => $nextOpening->format('M j, Y')]) }}</span>
                @endif
            </div>
        </div>
    </a>
    <div class="flex flex-wrap gap-2 px-5 pb-5">
        <form method="POST" action="{{ route('comparison.store', $listing) }}">
            @csrf
            <button type="submit" class="rounded-xl border border-[#d6d2c8] px-3 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                {{ __('Compare') }}
            </button>
        </form>
    </div>
    @if (auth()->user()?->role === 'tenant')
        @php($isSaved = $listing->is_favorited ?? false)
        <form method="POST" action="{{ $isSaved ? route('tenant.favorites.destroy', $listing) : route('tenant.favorites.store', $listing) }}" class="absolute right-3 top-3">
            @csrf
            @if ($isSaved)
                @method('DELETE')
            @endif
            <button data-favorite-button type="submit" aria-label="{{ $isSaved ? __('Remove :title from favorites', ['title' => $listing->title]) : __('Save :title to favorites', ['title' => $listing->title]) }}" class="grid h-11 w-11 place-items-center rounded-full bg-white/95 shadow-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] {{ $isSaved ? 'text-[#b8442f]' : 'text-[#123f42]' }}">
                <x-icon name="heart" class="h-6 w-6 {{ $isSaved ? 'fill-current' : '' }}" />
            </button>
        </form>
    @elseif (auth()->guest())
        <a href="{{ route('login') }}" aria-label="{{ __('Sign in to save') }}" title="{{ __('Sign in to save') }}" class="grid h-11 w-11 place-items-center rounded-full bg-white/95 shadow-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] absolute right-3 top-3 text-[#123f42]">
            <x-icon name="heart" class="h-6 w-6" />
        </a>
    @endif
</article>

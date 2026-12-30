@inject('listingFacts', 'App\Services\ListingFacts')
@php
    $minimumRent = $listing->minimum_rent ?? $listing->rooms->min('monthly_rent');
    $photoCount = $listing->cardPhotos->count();
@endphp
<article data-animate-card data-listing-id="{{ $listing->id }}" class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-sm transition-shadow duration-200 hover:shadow-lg">
    <a href="{{ route('listings.show', $listing->slug) }}" class="flex flex-1 flex-col focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold">
        @if ($photoCount > 0)
            <div class="relative">
                <div data-card-photos class="photo-strip flex aspect-[4/3] overflow-x-auto bg-brand-soft sm:overflow-hidden">
                    @foreach ($listing->cardPhotos as $photo)
                        <img src="{{ $photo->thumbnailUrl() }}" loading="lazy" draggable="false" alt="{{ $loop->first ? ($photo->alt_text ?? $listing->title) : '' }}" class="h-full w-full shrink-0 object-cover {{ $loop->first ? '' : 'sm:hidden' }}">
                    @endforeach
                </div>
                @if ($photoCount > 1)
                    <span aria-hidden="true" class="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-1.5 rounded-full bg-ink/60 px-2.5 py-1.5 sm:hidden">
                        @foreach ($listing->cardPhotos as $photo)
                            <span class="h-1.5 w-1.5 rounded-full bg-white"></span>
                        @endforeach
                    </span>
                @endif
            </div>
        @else
            <div class="flex aspect-[4/3] flex-col items-center justify-center gap-2 bg-brand-soft text-sm font-semibold text-body">
                <x-icon name="camera" class="h-8 w-8" />
                {{ __('No photos yet') }}
            </div>
        @endif
        <div class="flex flex-1 flex-col p-4">
            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                <p class="text-xl font-bold text-brand">₱{{ number_format($minimumRent) }}<span class="text-sm font-medium text-muted"> / {{ __('month') }}</span></p>
                @if (isset($listing->walking_minutes))
                    <span class="inline-flex items-center gap-1 text-sm font-semibold text-good"><x-icon name="walk" class="h-4 w-4" />{{ $listing->has_walking_route ? __(':count min walk', ['count' => $listing->walking_minutes]) : __(':count min · approximate', ['count' => $listing->walking_minutes]) }}</span>
                @endif
            </div>
            <h3 class="mt-1 font-bold leading-snug text-brand decoration-gold underline-offset-4 group-hover:underline">{{ $listing->title }}</h3>
            <p class="mt-0.5 text-sm text-muted">{{ $listing->neighborhood }}</p>
            @if ($listing->landlord->isVerifiedLandlord() || $listing->reviews_count > 0)
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                    @if ($listing->landlord->isVerifiedLandlord())
                        <x-verified-badge />
                    @endif
                    @if ($listing->reviews_count > 0)
                        <x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" />
                    @endif
                </div>
            @endif
            <ul class="mt-auto flex flex-wrap gap-x-4 gap-y-1.5 pt-3 text-sm text-body" aria-label="{{ __('Quick facts') }}">
                @foreach ($listingFacts->forCard($listing) as [$icon, $fact])
                    <li class="flex items-center gap-1.5"><x-icon :name="$icon" class="h-4 w-4 text-gold-dark" />{{ $fact }}</li>
                @endforeach
            </ul>
        </div>
    </a>
    <div class="absolute right-3 top-3 flex gap-2">
        <form method="POST" action="{{ route('comparison.store', $listing) }}">
            @csrf
            <button type="submit" aria-label="{{ __('Compare :title', ['title' => $listing->title]) }}" title="{{ __('Compare') }}" class="grid h-11 w-11 place-items-center rounded-full bg-white/95 text-brand shadow-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                <x-icon name="compare" />
            </button>
        </form>
        @if (auth()->user()?->role === 'tenant')
            @php($isSaved = $listing->is_favorited ?? false)
            <form method="POST" action="{{ $isSaved ? route('tenant.favorites.destroy', $listing) : route('tenant.favorites.store', $listing) }}">
                @csrf
                @if ($isSaved)
                    @method('DELETE')
                @endif
                <button data-favorite-button type="submit" aria-label="{{ $isSaved ? __('Remove :title from favorites', ['title' => $listing->title]) : __('Save :title to favorites', ['title' => $listing->title]) }}" class="grid h-11 w-11 place-items-center rounded-full bg-white/95 shadow-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ $isSaved ? 'text-danger' : 'text-brand' }}">
                    <x-icon name="heart" class="h-6 w-6 {{ $isSaved ? 'fill-current' : '' }}" />
                </button>
            </form>
        @elseif (auth()->guest())
            <a href="{{ route('login') }}" aria-label="{{ __('Sign in to save') }}" title="{{ __('Sign in to save') }}" class="grid h-11 w-11 place-items-center rounded-full bg-white/95 text-brand shadow-md transition hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                <x-icon name="heart" class="h-6 w-6" />
            </a>
        @endif
    </div>
</article>

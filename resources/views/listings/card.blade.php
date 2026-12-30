<article data-animate-card class="group overflow-hidden rounded-3xl border border-[#e7e2d7] bg-white shadow-sm transition-shadow duration-200 hover:shadow-lg">
    <a href="{{ route('listings.show', $listing->slug) }}" class="block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#c57d2a]">
        @if ($listing->photos->isNotEmpty())
            <img src="{{ asset('storage/'.$listing->photos->first()->path) }}" alt="{{ $listing->photos->first()->alt_text ?? $listing->title }}" class="aspect-[16/10] w-full object-cover">
        @else
            <div class="flex aspect-[16/10] items-center justify-center bg-[#eaf2ef] text-[#123f42]" aria-hidden="true">
                <span class="text-5xl font-semibold opacity-30">T.</span>
            </div>
        @endif
        <div class="p-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-lg font-bold text-[#123f42] group-hover:underline decoration-[#c57d2a] underline-offset-4">{{ $listing->title }}</h3>
                    <p class="mt-1 text-sm text-[#52676a]">{{ $listing->neighborhood }}</p>
                </div>
                @if (isset($listing->approximate_walking_minutes))
                    <span class="shrink-0 rounded-full bg-[#edf4ef] px-3 py-1 text-xs font-semibold text-[#24543e]">{{ $listing->approximate_walking_minutes }} min · approximate</span>
                @endif
            </div>
            @php($minimumRent = $listing->minimum_rent ?? $listing->rooms->min('monthly_rent'))
            <p class="mt-4 text-xl font-bold text-[#123f42]">₱{{ number_format($minimumRent) }}<span class="text-sm font-medium text-[#52676a]"> / month</span></p>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($listing->amenities->whereIn('slug', ['water', 'electricity', 'wi-fi'])->take(3) as $amenity)
                    <span class="rounded-full bg-[#f7f5ef] px-3 py-1 text-xs font-medium text-[#40575a]">{{ $amenity->name }}</span>
                @endforeach
                <span class="rounded-full bg-[#f7f5ef] px-3 py-1 text-xs font-medium text-[#40575a]">{{ $listing->rooms->count() }} {{ \Illuminate\Support\Str::plural('room', $listing->rooms->count()) }}</span>
            </div>
        </div>
    </a>
    <div class="flex flex-wrap gap-2 px-5 pb-5">
        <form method="POST" action="{{ route('comparison.store', $listing) }}">
            @csrf
            <button type="submit" class="rounded-xl border border-[#d6d2c8] px-3 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                Compare
            </button>
        </form>
        @auth
            @if (Auth::user()->role === 'tenant')
                @if ($listing->is_favorited ?? false)
                    <form method="POST" action="{{ route('tenant.favorites.destroy', $listing) }}">
                        @csrf
                        @method('DELETE')
                        <button data-favorite-button type="submit" aria-label="Remove {{ $listing->title }} from favorites" class="rounded-xl bg-[#fbf4e8] px-3 py-2 text-sm font-semibold text-[#76501d] hover:bg-[#f5e5c7] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                            Saved
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('tenant.favorites.store', $listing) }}">
                        @csrf
                        <button data-favorite-button type="submit" aria-label="Save {{ $listing->title }} to favorites" class="rounded-xl bg-[#fbf4e8] px-3 py-2 text-sm font-semibold text-[#76501d] hover:bg-[#f5e5c7] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                            Save
                        </button>
                    </form>
                @endif
            @endif
        @else
            <a href="{{ route('login') }}" class="rounded-xl bg-[#fbf4e8] px-3 py-2 text-sm font-semibold text-[#76501d] hover:bg-[#f5e5c7] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                Sign in to save
            </a>
        @endauth
    </div>
</article>

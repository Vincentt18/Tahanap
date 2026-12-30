<x-public-layout title="Compare boarding houses">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="mb-7">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">Side by side</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">Compare listings</h1>
            <p class="mt-2 text-sm text-[#52676a]">Compare up to three approved places at a time.</p>
        </header>

        @if (session('status'))
            <div role="status" class="mb-6 rounded-2xl border border-[#bfd8cc] bg-[#edf7f0] px-4 py-3 text-sm text-[#24543e]">{{ session('status') }}</div>
        @endif
        @error('comparison')
            <div role="alert" class="mb-6 rounded-2xl border border-[#e2b9ae] bg-[#fff0ec] px-4 py-3 text-sm text-[#8b3c2c]">{{ $message }}</div>
        @enderror

        @if ($listings->isNotEmpty())
            <div class="grid gap-5 md:grid-cols-3">
                @foreach ($listings as $listing)
                    <article class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                        @if ($listing->photos->isNotEmpty())
                            <img src="{{ asset('storage/'.$listing->photos->first()->path) }}" alt="{{ $listing->photos->first()->alt_text ?? $listing->title }}" class="aspect-[16/10] w-full rounded-2xl object-cover">
                        @else
                            <div class="flex aspect-[16/10] items-center justify-center rounded-2xl bg-[#eaf2ef] text-4xl font-semibold text-[#123f42]/30" aria-hidden="true">T.</div>
                        @endif

                        <h2 class="mt-4 text-lg font-bold text-[#123f42]">
                            <a href="{{ route('listings.show', $listing->slug) }}" class="underline decoration-[#c57d2a] underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ $listing->title }}</a>
                        </h2>
                        <p class="mt-1 text-sm text-[#52676a]">{{ $listing->neighborhood }}</p>

                        <dl class="mt-5 space-y-4 text-sm">
                            <div>
                                <dt class="font-semibold text-[#123f42]">Monthly rent</dt>
                                <dd class="mt-1 text-[#40575a]">
                                    @if ($listing->minimum_rent !== null)
                                        ₱{{ number_format($listing->minimum_rent) }}–₱{{ number_format($listing->maximum_rent) }}
                                    @else
                                        Contact the landlord
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">Rooms</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->rooms->count() }} listed</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">Room types</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->rooms->pluck('room_type')->unique()->map(fn ($type) => ucfirst($type))->join(', ') ?: 'Not listed' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">Availability</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->rooms->contains('is_available', true) ? 'Available rooms' : 'No rooms currently available' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">Utilities</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->amenities->where('category', 'utility')->pluck('name')->join(', ') ?: 'Not listed' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-[#123f42]">Neighborhood</dt>
                                <dd class="mt-1 text-[#40575a]">{{ $listing->neighborhood }}</dd>
                            </div>
                        </dl>

                        <form method="POST" action="{{ route('comparison.destroy', $listing) }}" class="mt-6 border-t border-[#eeeae2] pt-4">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-semibold text-[#8b3c2c] underline decoration-[#e2b9ae] underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Remove from comparison</button>
                        </form>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <h2 class="text-lg font-semibold text-[#123f42]">Choose a few places to compare.</h2>
                <p class="mt-2 text-sm leading-6 text-[#52676a]">Add listings from search results or a listing detail page. You can compare up to three.</p>
                <a href="{{ route('listings.search') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Find listings</a>
            </div>
        @endif
    </div>
</x-public-layout>

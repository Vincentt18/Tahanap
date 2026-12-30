<x-public-layout :title="$listing->title">
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('listings.search') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">← Back to search</a>

        <header data-scroll-reveal class="mt-6 flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ $listing->neighborhood }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42] sm:text-4xl">{{ $listing->title }}</h1>
            </div>
            @if ($listing->rooms->isNotEmpty())
                <p class="text-2xl font-bold text-[#123f42]">From ₱{{ number_format($listing->rooms->min('monthly_rent')) }}<span class="text-sm font-medium text-[#52676a]"> / month</span></p>
            @endif
        </header>

        @if ($listing->tourPhoto)
            <section data-scroll-reveal class="mt-7" aria-labelledby="tour-heading">
                <h2 id="tour-heading" class="mb-3 text-xl font-bold text-[#123f42]">360° room tour</h2>
                <div
                    data-panorama="{{ asset('storage/'.$listing->tourPhoto->path) }}"
                    role="region"
                    aria-label="Interactive 360-degree room tour"
                    class="h-[24rem] overflow-hidden rounded-3xl bg-[#17383a] sm:h-[32rem]"
                ></div>
                <p class="mt-2 text-sm text-[#52676a]">Drag to look around; use the controls to zoom or enter full screen.</p>
            </section>
        @endif

        <section data-scroll-reveal class="mt-7" aria-labelledby="gallery-heading">
            <h2 id="gallery-heading" class="mb-3 text-xl font-bold text-[#123f42]">Photo gallery</h2>
            @if ($listing->photos->isNotEmpty())
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($listing->photos->take(4) as $photo)
                        <img src="{{ asset('storage/'.$photo->path) }}" alt="{{ $photo->alt_text ?? $listing->title }}" class="{{ $loop->first ? 'aspect-[16/10] sm:row-span-2 sm:aspect-auto' : 'aspect-[16/10]' }} w-full rounded-3xl object-cover">
                    @endforeach
                </div>
            @elseif ($listing->tourPhoto)
                <img src="{{ asset('storage/'.$listing->tourPhoto->path) }}" alt="Panoramic room image for {{ $listing->title }}" class="aspect-[16/8] w-full rounded-3xl bg-[#eaf2ef] object-cover">
            @else
                <div class="flex aspect-[16/8] items-center justify-center rounded-3xl bg-[#eaf2ef] text-6xl font-semibold text-[#123f42]/30" aria-hidden="true">T.</div>
            @endif
        </section>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_21rem]">
            <div class="space-y-8">
                <section data-scroll-reveal>
                    <h2 class="text-xl font-bold text-[#123f42]">About this place</h2>
                    <p class="mt-3 whitespace-pre-line leading-7 text-[#40575a]">{{ $listing->description }}</p>
                </section>

                <section data-scroll-reveal>
                    <h2 class="text-xl font-bold text-[#123f42]">Rooms and rent</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($listing->rooms as $room)
                            <article class="rounded-2xl border border-[#e7e2d7] bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h3 class="font-semibold text-[#123f42]">{{ $room->name }}</h3>
                                        <p class="mt-1 text-sm text-[#52676a]">{{ ucfirst($room->room_type) }} · {{ $room->gender_policy === 'any' ? 'Any gender' : ($room->gender_policy === 'women_only' ? 'Women only' : 'Men only') }} · Capacity {{ $room->capacity }}</p>
                                    </div>
                                    <p class="font-bold text-[#123f42]">₱{{ number_format($room->monthly_rent) }}<span class="text-sm font-medium text-[#52676a]"> / month</span></p>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-[#52676a]">
                                    <span>{{ $room->is_available ? 'Available now' : 'Currently unavailable' }}</span>
                                    <span>Deposit: ₱{{ number_format($room->deposit) }}</span>
                                    <span>{{ $room->curfew ? 'Curfew '.\Illuminate\Support\Carbon::parse($room->curfew)->format('g:i A') : 'No curfew' }}</span>
                                </div>
                            </article>
                        @empty
                            <p class="rounded-2xl bg-white p-4 text-sm text-[#52676a]">Room details are being updated. Check back soon.</p>
                        @endforelse
                    </div>
                </section>

                @if ($listing->amenities->isNotEmpty())
                    <section data-scroll-reveal>
                        <h2 class="text-xl font-bold text-[#123f42]">Utilities and amenities</h2>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($listing->amenities as $amenity)
                                <li class="rounded-full bg-white px-4 py-2 text-sm font-medium text-[#40575a]">{{ $amenity->name }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section data-scroll-reveal aria-labelledby="map-heading">
                    <h2 id="map-heading" class="text-xl font-bold text-[#123f42]">Location map</h2>
                    <p class="mt-1 text-sm text-[#52676a]">
                        @if ($mapLocation['approximate'])
                            Approximate area only. {{ auth()->check() ? 'Verify your email' : 'Sign in' }} to see the exact address.
                        @else
                            Map pin for the listing address.
                        @endif
                    </p>
                    <div
                        data-detail-map
                        data-location="{{ json_encode($mapLocation, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                        role="region"
                        aria-label="{{ $mapLocation['approximate'] ? 'Approximate listing location map' : 'Listing address map' }}"
                        class="relative mt-3 h-72 overflow-hidden rounded-3xl border border-[#e7e2d7] bg-[#eaf2ef]"
                    >
                        <p data-map-status role="status" class="absolute left-3 right-3 top-3 z-[1000] rounded-xl bg-white px-3 py-2 text-xs text-[#52676a] shadow">Loading OpenStreetMap tiles…</p>
                    </div>
                    <p class="mt-2 text-xs text-[#52676a]">Map tiles © OpenStreetMap contributors.</p>
                </section>

                @auth
                    @if (Auth::user()->role === 'tenant' && ! $canSeeContactDetails)
                        <section class="rounded-3xl border border-[#e7e2d7] bg-white p-5">
                            <h2 class="text-lg font-bold text-[#123f42]">Interested in this place?</h2>
                            <p class="mt-2 text-sm leading-6 text-[#52676a]">Verify your email to ask the landlord a question or request a visit.</p>
                            <a href="{{ route('verification.notice') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Verify your email</a>
                        </section>
                    @elseif (Auth::user()->role === 'tenant')
                        <section data-scroll-reveal class="grid gap-6 border-t border-[#e7e2d7] pt-7 sm:grid-cols-2" aria-label="Contact the landlord">
                            <form id="inquiry-form" method="POST" action="{{ route('tenant.inquiries.store', $listing) }}" class="rounded-3xl border border-[#e7e2d7] bg-white p-5">
                                @csrf
                                <h2 class="text-lg font-bold text-[#123f42]">Ask the landlord</h2>
                                <label for="inquiry-room" class="mt-4 block text-sm font-semibold text-[#123f42]">Room (optional)</label>
                                <select id="inquiry-room" name="inquiry_room_id" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    <option value="">Not sure yet</option>
                                    @foreach ($listing->rooms->where('is_available', true) as $room)
                                        <option value="{{ $room->id }}" @selected((string) old('inquiry_room_id') === (string) $room->id)>{{ $room->name }} · ₱{{ number_format($room->monthly_rent) }}/month</option>
                                    @endforeach
                                </select>
                                @error('inquiry_room_id')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label for="inquiry-message" class="mt-4 block text-sm font-semibold text-[#123f42]">Message</label>
                                <textarea id="inquiry-message" name="inquiry_message" rows="4" minlength="10" maxlength="2000" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('inquiry_message') }}</textarea>
                                @error('inquiry_message')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label class="mt-4 flex items-start gap-2 text-xs leading-5 text-[#52676a]">
                                    <input type="checkbox" name="inquiry_privacy_consent" value="1" required @checked(old('inquiry_privacy_consent')) class="mt-1 rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                                    <span>I consent to share this message and my account contact details with this listing's landlord to respond to my inquiry.</span>
                                </label>
                                @error('inquiry_privacy_consent')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <button type="submit" class="mt-5 w-full rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Send inquiry</button>
                            </form>

                            <form id="visit-form" method="POST" action="{{ route('tenant.visit-requests.store', $listing) }}" class="rounded-3xl border border-[#e7e2d7] bg-white p-5">
                                @csrf
                                <h2 class="text-lg font-bold text-[#123f42]">Request a visit</h2>
                                <label for="visit-room" class="mt-4 block text-sm font-semibold text-[#123f42]">Room (optional)</label>
                                <select id="visit-room" name="visit_room_id" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    <option value="">Not sure yet</option>
                                    @foreach ($listing->rooms->where('is_available', true) as $room)
                                        <option value="{{ $room->id }}" @selected((string) old('visit_room_id') === (string) $room->id)>{{ $room->name }} · ₱{{ number_format($room->monthly_rent) }}/month</option>
                                    @endforeach
                                </select>
                                @error('visit_room_id')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label for="requested-at" class="mt-4 block text-sm font-semibold text-[#123f42]">Preferred date and time</label>
                                <input id="requested-at" name="requested_at" type="datetime-local" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('requested_at') }}" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                @error('requested_at')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label for="visit-message" class="mt-4 block text-sm font-semibold text-[#123f42]">Note (optional)</label>
                                <textarea id="visit-message" name="visit_message" rows="3" maxlength="2000" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('visit_message') }}</textarea>
                                @error('visit_message')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label class="mt-4 flex items-start gap-2 text-xs leading-5 text-[#52676a]">
                                    <input type="checkbox" name="visit_privacy_consent" value="1" required @checked(old('visit_privacy_consent')) class="mt-1 rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                                    <span>I consent to share this request and my account contact details with this listing's landlord to arrange a visit.</span>
                                </label>
                                @error('visit_privacy_consent')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <button type="submit" class="mt-5 w-full rounded-xl bg-[#c57d2a] px-4 py-3 text-sm font-semibold text-white hover:bg-[#a9631c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#123f42]">Send visit request</button>
                            </form>
                        </section>
                    @endif
                @else
                    <section class="rounded-3xl border border-[#e7e2d7] bg-white p-5">
                        <h2 class="text-lg font-bold text-[#123f42]">Interested in this place?</h2>
                        <p class="mt-2 text-sm leading-6 text-[#52676a]">Sign in as a tenant to ask the landlord a question or request a visit.</p>
                        <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Log in to contact the landlord</a>
                    </section>
                @endauth
            </div>

            <aside class="h-fit rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-[#123f42]">Location and host</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('comparison.store', $listing) }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-[#d6d2c8] px-3 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                            Add to compare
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
                        <a href="{{ route('login') }}" class="rounded-xl bg-[#fbf4e8] px-3 py-2 text-sm font-semibold text-[#76501d] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Sign in to save</a>
                    @endauth
                </div>
                @if ($canSeeContactDetails)
                    <p class="mt-3 text-sm leading-6 text-[#40575a]">{{ $listing->address }}</p>
                    <div class="mt-5 border-t border-[#eeeae2] pt-4">
                        <p class="text-sm text-[#52676a]">Listed by</p>
                        <p class="mt-1 font-semibold text-[#123f42]">{{ $listing->landlord->name }}</p>
                        @if ($listing->landlord->phone)
                            <p class="mt-1 text-sm text-[#40575a]">{{ $listing->landlord->phone }}</p>
                        @endif
                    </div>
                @elseif (auth()->check())
                    <p class="mt-3 text-sm leading-6 text-[#52676a]">Verify your email to see the exact address and landlord contact details.</p>
                    <a href="{{ route('verification.notice') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Verify your email</a>
                @else
                    <p class="mt-3 text-sm leading-6 text-[#52676a]">Sign in to see the exact address and landlord contact details.</p>
                    <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Log in to see details</a>
                @endif
                <p class="mt-5 rounded-2xl bg-[#f7f5ef] p-4 text-xs leading-5 text-[#52676a]">Please verify availability and house rules directly with the landlord before making a decision.</p>
            </aside>
        </div>
    </div>
</x-public-layout>

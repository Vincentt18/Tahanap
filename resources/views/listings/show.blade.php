@php
    $summary = $listing->rooms->isNotEmpty()
        ? __('Rooms from ₱:amount per month in :place.', ['amount' => number_format($listing->rooms->min('monthly_rent')), 'place' => $listing->neighborhood])
        : __('Boarding house in :place.', ['place' => $listing->neighborhood]);
@endphp
<x-public-layout
    :title="$listing->title"
    :description="$summary.' '.Str::limit(Str::squish($listing->description), 110)"
    :image="($listing->photos->firstWhere('is_cover', true) ?? $listing->photos->first())?->url()"
    :canonical="route('listings.show', $listing->slug)"
    :indexable="! $isPreview"
>
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        @if ($isPreview)
            <div role="status" class="mb-6 rounded-2xl border border-[#ecd9b5] bg-[#fbf4e8] px-4 py-3 text-sm text-[#5b482e]">{{ __('Preview only. This listing is not public right now; only its landlord and admins can see this page.') }}</div>
        @endif
        <a href="{{ route('listings.search') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">← {{ __('Back to search') }}</a>

        <header class="mt-6 flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ $listing->neighborhood }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42] sm:text-4xl">{{ $listing->title }}</h1>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    @if ($listing->landlord->isVerifiedLandlord())
                        <x-verified-badge />
                    @endif
                    @if ($listing->reviews_count > 0)
                        <a href="#reviews"><x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" /></a>
                    @endif
                </div>
            </div>
            @if ($listing->rooms->isNotEmpty())
                <p class="text-2xl font-bold text-[#123f42]">{{ __('From ₱:amount', ['amount' => number_format($listing->rooms->min('monthly_rent'))]) }}<span class="text-sm font-medium text-[#52676a]"> / {{ __('month') }}</span></p>
            @endif
        </header>

        @include('listings.quick-facts')

        @if ($listing->tourPhoto)
            <section class="mt-7" aria-labelledby="tour-heading">
                <h2 id="tour-heading" class="mb-3 text-xl font-bold text-[#123f42]">{{ __('360° room tour') }}</h2>
                <div
                    data-panorama="{{ $listing->tourPhoto->url() }}"
                    role="region"
                    aria-label="{{ __('Interactive 360-degree room tour') }}"
                    class="h-[24rem] overflow-hidden rounded-3xl bg-[#17383a] sm:h-[32rem]"
                ></div>
                <p class="mt-2 text-sm text-[#52676a]">{{ __('Drag to look around; use the controls to zoom or enter full screen.') }}</p>
            </section>
        @endif

        <section class="mt-7" aria-labelledby="gallery-heading">
            <h2 id="gallery-heading" class="mb-3 text-xl font-bold text-[#123f42]">{{ __('Photo gallery') }}</h2>
            @if ($listing->photos->isNotEmpty())
                @include('listings.photo-carousel')
            @elseif ($listing->tourPhoto)
                <img src="{{ $listing->tourPhoto->thumbnailUrl() }}" alt="{{ __('Panoramic room image for :title', ['title' => $listing->title]) }}" class="aspect-[16/8] w-full rounded-3xl bg-[#eaf2ef] object-cover">
            @else
                <div class="flex aspect-[16/8] flex-col items-center justify-center gap-2 rounded-3xl bg-[#eaf2ef] font-semibold text-[#40575a]">
                    <x-icon name="camera" class="h-10 w-10" />
                    {{ __('No photos yet') }}
                </div>
            @endif
        </section>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_21rem]">
            <div class="space-y-8">
                <section>
                    <h2 class="text-xl font-bold text-[#123f42]">{{ __('About this place') }}</h2>
                    <p class="mt-3 whitespace-pre-line leading-7 text-[#40575a]">{{ $listing->description }}</p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-[#123f42]">{{ __('Rooms and rent') }}</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($listing->rooms as $room)
                            <article class="rounded-2xl border border-[#e7e2d7] bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h3 class="font-semibold text-[#123f42]">{{ $room->name }}</h3>
                                        <p class="mt-1 text-sm text-[#52676a]">{{ __(ucfirst($room->room_type)) }} · {{ $room->gender_policy === 'any' ? __('Any gender') : ($room->gender_policy === 'women_only' ? __('Women only') : __('Men only')) }} · {{ __('Capacity :count', ['count' => $room->capacity]) }}</p>
                                    </div>
                                    <p class="font-bold text-[#123f42]">₱{{ number_format($room->monthly_rent) }}<span class="text-sm font-medium text-[#52676a]"> / {{ __('month') }}</span></p>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-[#52676a]">
                                    <x-room-availability :room="$room" class="font-semibold text-[#24543e]" />
                                    <span>{{ __('Deposit: ₱:amount', ['amount' => number_format($room->deposit)]) }}</span>
                                    <span>{{ $room->curfew ? __('Curfew :time', ['time' => \Illuminate\Support\Carbon::parse($room->curfew)->format('g:i A')]) : __('No curfew') }}</span>
                                </div>
                                <div class="mt-3 rounded-xl bg-[#f7f5ef] p-3 text-sm text-[#40575a]">
                                    <p class="font-semibold text-[#123f42]">{{ __('Estimated move-in cost: ₱:amount', ['amount' => number_format($room->moveInCost())]) }}</p>
                                    <p class="mt-1 text-xs leading-5">
                                        @if ($room->monthly_utilities === null)
                                            {{ __('First month’s rent and deposit. Ask the landlord about utilities, which are not included here.') }}
                                        @elseif ($room->monthly_utilities === 0)
                                            {{ __('First month’s rent and deposit. Utilities are included in the rent.') }}
                                        @else
                                            {{ __('First month’s rent, deposit, and about ₱:amount for utilities.', ['amount' => number_format($room->monthly_utilities)]) }}
                                        @endif
                                    </p>
                                </div>
                            </article>
                        @empty
                            <p class="rounded-2xl bg-white p-4 text-sm text-[#52676a]">{{ __('Room details are being updated. Check back soon.') }}</p>
                        @endforelse
                    </div>
                </section>

                @if ($listing->amenities->isNotEmpty())
                    <section>
                        <h2 class="text-xl font-bold text-[#123f42]">{{ __('Utilities and amenities') }}</h2>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($listing->amenities as $amenity)
                                <li class="rounded-full bg-white px-4 py-2 text-sm font-medium text-[#40575a]">{{ __($amenity->name) }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section aria-labelledby="map-heading">
                    <h2 id="map-heading" class="text-xl font-bold text-[#123f42]">{{ __('Location map') }}</h2>
                    <p class="mt-1 text-sm text-[#52676a]">
                        @if ($mapLocation['approximate'])
                            {{ auth()->check() ? __('Approximate area only. Verify your email to see the exact address.') : __('Approximate area only. Sign in to see the exact address.') }}
                        @else
                            {{ __('Map pin for the listing address.') }}
                        @endif
                    </p>
                    <div
                        data-detail-map
                        data-location="{{ json_encode($mapLocation, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                        role="region"
                        aria-label="{{ $mapLocation['approximate'] ? 'Approximate listing location map' : 'Listing address map' }}"
                        class="relative mt-3 h-72 overflow-hidden rounded-3xl border border-[#e7e2d7] bg-[#eaf2ef]"
                    >
                        <p data-map-status role="status" class="absolute left-3 right-3 top-3 z-[1000] rounded-xl bg-white px-3 py-2 text-xs text-[#52676a] shadow">{{ __('Loading OpenStreetMap tiles…') }}</p>
                    </div>
                    <p class="mt-2 text-xs text-[#52676a]">{{ __('Map tiles © OpenStreetMap contributors.') }}</p>
                </section>

                @include('listings.reviews')

                @auth
                    @if (Auth::user()->role === 'tenant' && ! $canSeeContactDetails)
                        <section id="contact" class="scroll-mt-4 rounded-3xl border border-[#e7e2d7] bg-white p-5">
                            <h2 class="text-lg font-bold text-[#123f42]">{{ __('Interested in this place?') }}</h2>
                            <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Verify your email to ask the landlord a question or request a visit.') }}</p>
                            <a href="{{ route('verification.notice') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Verify your email') }}</a>
                        </section>
                    @elseif (Auth::user()->role === 'tenant')
                        <section id="contact" class="scroll-mt-4 grid gap-6 border-t border-[#e7e2d7] pt-7 sm:grid-cols-2" aria-label="{{ __('Contact the landlord') }}">
                            <form id="inquiry-form" method="POST" action="{{ route('tenant.inquiries.store', $listing) }}" class="rounded-3xl border border-[#e7e2d7] bg-white p-5">
                                @csrf
                                <h2 class="text-lg font-bold text-[#123f42]">{{ __('Ask the landlord') }}</h2>
                                <label for="inquiry-room" class="mt-4 block text-sm font-semibold text-[#123f42]">{{ __('Room (optional)') }}</label>
                                <select id="inquiry-room" name="inquiry_room_id" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    <option value="">{{ __('Not sure yet') }}</option>
                                    @foreach ($listing->rooms->filter(fn ($room) => $room->isAvailable() || $room->opensOn()) as $room)
                                        <option value="{{ $room->id }}" @selected((string) old('inquiry_room_id') === (string) $room->id)>{{ $room->name }} · ₱{{ number_format($room->monthly_rent) }}/{{ __('month') }}{{ $room->opensOn() ? ' · '.__('Available from :date', ['date' => $room->opensOn()->format('M j, Y')]) : '' }}</option>
                                    @endforeach
                                </select>
                                @error('inquiry_room_id')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label for="inquiry-message" class="mt-4 block text-sm font-semibold text-[#123f42]">{{ __('Message') }}</label>
                                <textarea id="inquiry-message" name="inquiry_message" rows="4" minlength="10" maxlength="2000" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('inquiry_message') }}</textarea>
                                @error('inquiry_message')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label class="mt-4 flex items-start gap-2 text-xs leading-5 text-[#52676a]">
                                    <input type="checkbox" name="inquiry_privacy_consent" value="1" required @checked(old('inquiry_privacy_consent')) class="mt-1 rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                                    <span>{{ __('I consent to share this message and my account contact details with this listing\'s landlord to respond to my inquiry.') }}</span>
                                </label>
                                @error('inquiry_privacy_consent')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <button type="submit" class="mt-5 w-full rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Send inquiry') }}</button>
                            </form>

                            <form id="visit-form" method="POST" action="{{ route('tenant.visit-requests.store', $listing) }}" class="rounded-3xl border border-[#e7e2d7] bg-white p-5">
                                @csrf
                                <h2 class="text-lg font-bold text-[#123f42]">{{ __('Request a visit') }}</h2>
                                <label for="visit-room" class="mt-4 block text-sm font-semibold text-[#123f42]">{{ __('Room (optional)') }}</label>
                                <select id="visit-room" name="visit_room_id" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                                    <option value="">{{ __('Not sure yet') }}</option>
                                    @foreach ($listing->rooms->filter(fn ($room) => $room->isAvailable()) as $room)
                                        <option value="{{ $room->id }}" @selected((string) old('visit_room_id') === (string) $room->id)>{{ $room->name }} · ₱{{ number_format($room->monthly_rent) }}/{{ __('month') }}</option>
                                    @endforeach
                                </select>
                                @error('visit_room_id')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <x-visit-time-input class="mt-4" :slots="$visitSlots" />

                                <label for="visit-message" class="mt-4 block text-sm font-semibold text-[#123f42]">{{ __('Note (optional)') }}</label>
                                <textarea id="visit-message" name="visit_message" rows="3" maxlength="2000" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('visit_message') }}</textarea>
                                @error('visit_message')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <label class="mt-4 flex items-start gap-2 text-xs leading-5 text-[#52676a]">
                                    <input type="checkbox" name="visit_privacy_consent" value="1" required @checked(old('visit_privacy_consent')) class="mt-1 rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                                    <span>{{ __('I consent to share this request and my account contact details with this listing\'s landlord to arrange a visit.') }}</span>
                                </label>
                                @error('visit_privacy_consent')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror

                                <button type="submit" @disabled($visitSlots?->isEmpty()) class="mt-5 w-full rounded-xl bg-[#c57d2a] px-4 py-3 text-sm font-semibold text-white hover:bg-[#a9631c] disabled:cursor-not-allowed disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#123f42]">{{ __('Send visit request') }}</button>
                            </form>
                        </section>
                    @endif
                @else
                    <section id="contact" class="scroll-mt-4 rounded-3xl border border-[#e7e2d7] bg-white p-5">
                        <h2 class="text-lg font-bold text-[#123f42]">{{ __('Interested in this place?') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Sign in as a tenant to ask the landlord a question or request a visit.') }}</p>
                        <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Log in to contact the landlord') }}</a>
                    </section>
                @endauth
            </div>

            <aside class="h-fit rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-[#123f42]">{{ __('Location and host') }}</h2>
                @unless ($isPreview)
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('comparison.store', $listing) }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-[#d6d2c8] px-3 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                            {{ __('Add to compare') }}
                        </button>
                    </form>
                    @auth
                        @if (Auth::user()->role === 'tenant')
                            @if ($listing->is_favorited ?? false)
                                <form method="POST" action="{{ route('tenant.favorites.destroy', $listing) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button data-favorite-button type="submit" aria-label="{{ __('Remove :title from favorites', ['title' => $listing->title]) }}" class="rounded-xl bg-[#fbf4e8] px-3 py-2 text-sm font-semibold text-[#76501d] hover:bg-[#f5e5c7] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                                        {{ __('Saved') }}
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('tenant.favorites.store', $listing) }}">
                                    @csrf
                                    <button data-favorite-button type="submit" aria-label="{{ __('Save :title to favorites', ['title' => $listing->title]) }}" class="rounded-xl bg-[#fbf4e8] px-3 py-2 text-sm font-semibold text-[#76501d] hover:bg-[#f5e5c7] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                                        {{ __('Save') }}
                                    </button>
                                </form>
                            @endif
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="rounded-xl bg-[#fbf4e8] px-3 py-2 text-sm font-semibold text-[#76501d] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Sign in to save') }}</a>
                    @endauth
                </div>
                @endunless
                @if ($canSeeContactDetails)
                    <p class="mt-3 text-sm leading-6 text-[#40575a]">{{ $listing->address }}</p>
                    <div class="mt-5 border-t border-[#eeeae2] pt-4">
                        <p class="text-sm text-[#52676a]">{{ __('Listed by') }}</p>
                        <p class="mt-1 font-semibold text-[#123f42]">{{ $listing->landlord->name }}</p>
                        @if ($listing->landlord->isVerifiedLandlord())
                            <x-verified-badge class="mt-2" />
                        @endif
                        @if ($listing->landlord->phone)
                            <p class="mt-1 text-sm text-[#40575a]">{{ $listing->landlord->phone }}</p>
                        @endif
                    </div>
                @elseif (auth()->check())
                    <p class="mt-3 text-sm leading-6 text-[#52676a]">{{ __('Verify your email to see the exact address and landlord contact details.') }}</p>
                    <a href="{{ route('verification.notice') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Verify your email') }}</a>
                @else
                    <p class="mt-3 text-sm leading-6 text-[#52676a]">{{ __('Sign in to see the exact address and landlord contact details.') }}</p>
                    <a href="{{ route('login') }}" class="mt-4 inline-flex rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Log in to see details') }}</a>
                @endif
                <p class="mt-5 rounded-2xl bg-[#f7f5ef] p-4 text-xs leading-5 text-[#52676a]">{{ __('Please verify availability and house rules directly with the landlord before making a decision.') }}</p>
                @if ($canReport)
                    @include('listings.report-form')
                @endif
            </aside>
        </div>
    </div>

    @if (! $isPreview && in_array(auth()->user()?->role, [null, 'tenant'], true))
        <div data-contact-bar class="fixed inset-x-0 bottom-0 z-40 flex h-16 items-center justify-between gap-4 border-t border-[#e7e2d7] bg-white px-4 shadow-[0_-8px_24px_rgba(18,63,66,0.08)] sm:hidden">
            <p class="min-w-0 truncate font-bold text-[#123f42]">
                @if ($listing->rooms->isNotEmpty())
                    ₱{{ number_format($listing->rooms->min('monthly_rent')) }}<span class="text-sm font-medium text-[#52676a]"> / {{ __('month') }}</span>
                @else
                    {{ $listing->title }}
                @endif
            </p>
            <a href="#contact" class="shrink-0 rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">{{ __('Ask or visit') }}</a>
        </div>
    @endif
</x-public-layout>

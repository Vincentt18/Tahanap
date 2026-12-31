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
            <div role="status" class="mb-6 rounded-2xl border border-warn-line bg-warn-soft px-4 py-3 text-sm text-warn">{{ __('Preview only. This listing is not public right now; only its landlord and admins can see this page.') }}</div>
        @endif
        <a href="{{ route('listings.search') }}" class="link">← {{ __('Back to search') }}</a>

        <header class="mt-6 flex flex-wrap items-end justify-between gap-5">
            <div>
                <p class="eyebrow">{{ $listing->neighborhood }}</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-brand sm:text-4xl">{{ $listing->title }}</h1>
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
                <p class="text-2xl font-bold text-brand lg:hidden">{{ __('From ₱:amount', ['amount' => number_format($listing->rooms->min('monthly_rent'))]) }}<span class="text-sm font-medium text-muted"> / {{ __('month') }}</span></p>
            @endif
        </header>

        @include('listings.quick-facts')

        <section class="mt-6" aria-labelledby="gallery-heading">
            <h2 id="gallery-heading" class="sr-only">{{ __('Photo gallery') }}</h2>
            @if ($listing->photos->isNotEmpty())
                @include('listings.photo-gallery')
            @else
                <div class="flex items-center justify-center gap-3 rounded-2xl bg-brand-soft px-5 py-8 font-semibold text-body">
                    <x-icon name="camera" class="h-7 w-7" />
                    {{ __('No photos yet') }}
                </div>
            @endif
        </section>

        @if ($listing->tourPhoto)
            <section class="mt-7" aria-labelledby="tour-heading">
                <h2 id="tour-heading" class="mb-3 text-xl font-bold text-brand">{{ __('360° room tour') }}</h2>
                <div
                    data-panorama="{{ $listing->tourPhoto->url() }}"
                    role="region"
                    aria-label="{{ __('Interactive 360-degree room tour') }}"
                    class="h-[24rem] overflow-hidden rounded-2xl bg-ink sm:h-[32rem]"
                ></div>
                <p class="mt-2 text-sm text-muted">{{ __('Drag to look around; use the controls to zoom or enter full screen.') }}</p>
            </section>
        @endif

        <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_21rem]">
            <div class="space-y-8">
                <section>
                    <h2 class="text-xl font-bold text-brand">{{ __('About this place') }}</h2>
                    <p class="mt-3 whitespace-pre-line leading-7 text-body">{{ $listing->description }}</p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-brand">{{ __('Rooms and rent') }}</h2>
                    <div class="mt-4 space-y-3">
                        @forelse ($listing->rooms as $room)
                            <article class="rounded-2xl border border-line bg-white p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h3 class="font-semibold text-brand">{{ $room->name }}</h3>
                                        <p class="mt-1 text-sm text-muted">{{ __(ucfirst($room->room_type)) }} · {{ $room->genderLabel() }} · {{ __('Capacity :count', ['count' => $room->capacity]) }}</p>
                                    </div>
                                    <p class="font-bold text-brand">₱{{ number_format($room->monthly_rent) }}<span class="text-sm font-medium text-muted"> / {{ __('month') }}</span></p>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                                    <x-room-availability :room="$room" class="font-semibold text-good" />
                                    <span>{{ __('Deposit: ₱:amount', ['amount' => number_format($room->deposit)]) }}</span>
                                    <span>{{ $room->curfewLabel() }}</span>
                                </div>
                                @php($houseRules = $room->houseRules())
                                @if ($houseRules !== [])
                                    <ul class="mt-3 flex flex-wrap gap-2 text-sm text-body" aria-label="{{ __('House rules') }}">
                                        @foreach ($houseRules as $rule)
                                            <li class="rounded-full border border-line px-3 py-1">{{ $rule }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <div class="mt-3 rounded-xl bg-cream p-3 text-sm text-body">
                                    <p class="font-semibold text-brand">{{ __('Estimated move-in cost: ₱:amount', ['amount' => number_format($room->moveInCost())]) }}</p>
                                    <p class="mt-1 text-xs leading-5">
                                        @if ($room->monthsPaidFirst() > 1)
                                            {{ __('Includes :count months of rent and the deposit.', ['count' => $room->monthsPaidFirst()]) }}
                                            {{ $room->monthly_utilities === null ? __('Ask the landlord about utilities, which are not included here.') : ($room->monthly_utilities === 0 ? __('Utilities are included in the rent.') : __('Also includes about ₱:amount for utilities.', ['amount' => number_format($room->monthly_utilities)])) }}
                                        @elseif ($room->monthly_utilities === null)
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
                            <p class="rounded-2xl bg-white p-4 text-sm text-muted">{{ __('Room details are being updated. Check back soon.') }}</p>
                        @endforelse
                    </div>
                </section>

                @if ($listing->amenities->isNotEmpty())
                    <section>
                        <h2 class="text-xl font-bold text-brand">{{ __('Utilities and amenities') }}</h2>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($listing->amenities as $amenity)
                                <li class="rounded-full bg-white px-4 py-2 text-sm font-medium text-body">{{ __($amenity->name) }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section aria-labelledby="map-heading">
                    <h2 id="map-heading" class="text-xl font-bold text-brand">{{ __('Location map') }}</h2>
                    <p class="mt-1 text-sm text-muted">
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
                        class="relative mt-3 h-72 overflow-hidden rounded-2xl border border-line bg-brand-soft"
                    >
                        <p data-map-status role="status" class="absolute left-3 right-3 top-3 z-[1000] rounded-xl bg-white px-3 py-2 text-xs text-muted shadow">{{ __('Loading OpenStreetMap tiles…') }}</p>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ __('Map tiles © OpenStreetMap contributors.') }}</p>
                </section>

                @include('listings.reviews')

                @auth
                    @if (Auth::user()->role === 'tenant' && ! $canSeeContactDetails)
                        <section id="contact" class="scroll-mt-4 rounded-2xl border border-line bg-white p-5">
                            <h2 class="text-lg font-bold text-brand">{{ __('Interested in this place?') }}</h2>
                            <p class="mt-2 text-sm leading-6 text-muted">{{ __('Verify your email to ask the landlord a question or request a visit.') }}</p>
                            <a href="{{ route('verification.notice') }}" class="btn btn-main mt-4">{{ __('Verify your email') }}</a>
                        </section>
                    @elseif (Auth::user()->role === 'tenant')
                        <section id="contact" class="scroll-mt-4 grid gap-6 border-t border-line pt-7 sm:grid-cols-2" aria-label="{{ __('Contact the landlord') }}">
                            <div role="note" class="flex items-start gap-3 rounded-2xl border border-warn-line bg-warn-soft p-4 text-sm leading-6 text-warn sm:col-span-2">
                                <x-icon name="shield" class="mt-0.5" />
                                <div>
                                    <p class="font-bold">{{ __('Stay safe') }}</p>
                                    <p>{{ __('Visit the room before you pay any deposit, and ask for a receipt. If something feels wrong, do not pay, and report the listing.') }}</p>
                                </div>
                            </div>
                            <form id="inquiry-form" method="POST" action="{{ route('tenant.inquiries.store', $listing) }}" class="scroll-mt-4 rounded-2xl border border-line bg-white p-5">
                                @csrf
                                <h2 class="text-lg font-bold text-brand">{{ __('Ask the landlord') }}</h2>
                                <label for="inquiry-room" class="mt-4 block text-sm font-semibold text-brand">{{ __('Room (optional)') }}</label>
                                <select id="inquiry-room" name="inquiry_room_id" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                                    <option value="">{{ __('Not sure yet') }}</option>
                                    @foreach ($listing->rooms->filter(fn ($room) => $room->isAvailable() || $room->opensOn()) as $room)
                                        <option value="{{ $room->id }}" @selected((string) old('inquiry_room_id') === (string) $room->id)>{{ $room->name }} · ₱{{ number_format($room->monthly_rent) }}/{{ __('month') }}{{ $room->opensOn() ? ' · '.__('Available from :date', ['date' => $room->opensOn()->format('M j, Y')]) : '' }}</option>
                                    @endforeach
                                </select>
                                @error('inquiry_room_id')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror

                                <label for="inquiry-message" class="mt-4 block text-sm font-semibold text-brand">{{ __('Message') }}</label>
                                <textarea id="inquiry-message" name="inquiry_message" rows="4" minlength="10" maxlength="2000" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ old('inquiry_message') }}</textarea>
                                @error('inquiry_message')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror

                                <label class="mt-4 flex items-start gap-2 text-xs leading-5 text-muted">
                                    <input type="checkbox" name="inquiry_privacy_consent" value="1" required @checked(old('inquiry_privacy_consent')) class="mt-1 rounded border-field text-brand focus:ring-gold">
                                    <span>{{ __('I consent to share this message and my account contact details with this listing\'s landlord to respond to my inquiry.') }}</span>
                                </label>
                                @error('inquiry_privacy_consent')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror

                                <button type="submit" class="btn btn-main mt-5 w-full">{{ __('Send inquiry') }}</button>
                            </form>

                            <form id="visit-form" method="POST" action="{{ route('tenant.visit-requests.store', $listing) }}" class="scroll-mt-4 rounded-2xl border border-line bg-white p-5">
                                @csrf
                                <h2 class="text-lg font-bold text-brand">{{ __('Request a visit') }}</h2>
                                <label for="visit-room" class="mt-4 block text-sm font-semibold text-brand">{{ __('Room (optional)') }}</label>
                                <select id="visit-room" name="visit_room_id" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                                    <option value="">{{ __('Not sure yet') }}</option>
                                    @foreach ($listing->rooms->filter(fn ($room) => $room->isAvailable()) as $room)
                                        <option value="{{ $room->id }}" @selected((string) old('visit_room_id') === (string) $room->id)>{{ $room->name }} · ₱{{ number_format($room->monthly_rent) }}/{{ __('month') }}</option>
                                    @endforeach
                                </select>
                                @error('visit_room_id')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror

                                <x-visit-time-input class="mt-4" :slots="$visitSlots" />

                                <label for="visit-message" class="mt-4 block text-sm font-semibold text-brand">{{ __('Note (optional)') }}</label>
                                <textarea id="visit-message" name="visit_message" rows="3" maxlength="2000" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ old('visit_message') }}</textarea>
                                @error('visit_message')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror

                                <label class="mt-4 flex items-start gap-2 text-xs leading-5 text-muted">
                                    <input type="checkbox" name="visit_privacy_consent" value="1" required @checked(old('visit_privacy_consent')) class="mt-1 rounded border-field text-brand focus:ring-gold">
                                    <span>{{ __('I consent to share this request and my account contact details with this listing\'s landlord to arrange a visit.') }}</span>
                                </label>
                                @error('visit_privacy_consent')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror

                                <button type="submit" @disabled($visitSlots?->isEmpty()) class="btn btn-main mt-5 w-full">{{ __('Send visit request') }}</button>
                            </form>
                        </section>
                    @endif
                @else
                    <section id="contact" class="scroll-mt-4 rounded-2xl border border-line bg-white p-5">
                        <h2 class="text-lg font-bold text-brand">{{ __('Interested in this place?') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-muted">{{ __('Sign in as a tenant to ask the landlord a question or request a visit.') }}</p>
                        <a href="{{ route('login') }}" class="btn btn-main mt-4">{{ __('Log in to contact the landlord') }}</a>
                    </section>
                @endauth
            </div>

            <aside class="h-fit rounded-2xl border border-line bg-white p-5 shadow-sm lg:sticky lg:top-4 lg:max-h-[calc(100vh-2rem)] lg:overflow-y-auto">
                @if ($listing->rooms->isNotEmpty())
                    <p class="text-2xl font-bold text-brand">{{ __('From ₱:amount', ['amount' => number_format($listing->rooms->min('monthly_rent'))]) }}<span class="text-sm font-medium text-muted"> / {{ __('month') }}</span></p>
                    @if ($listing->freeBedCount() > 0)
                        <p class="mt-1 flex items-center gap-2 text-sm font-semibold text-good"><x-icon name="bed" />{{ trans_choice(':count bed left|:count beds left', $listing->freeBedCount()) }}</p>
                    @elseif ($nextOpening = $listing->nextOpening())
                        <p class="mt-1 flex items-center gap-2 text-sm font-semibold text-warn"><x-icon name="calendar" />{{ __('Available from :date', ['date' => $nextOpening->format('M j, Y')]) }}</p>
                    @endif
                @endif
                @if (! $isPreview && in_array(auth()->user()?->role, [null, 'tenant'], true))
                    @php($canContact = auth()->check() && $canSeeContactDetails)
                    <div class="mt-4 grid gap-2 max-sm:hidden">
                        <a href="{{ $canContact ? '#visit-form' : '#contact' }}" class="btn btn-main">{{ __('Request a visit') }}</a>
                        <a href="{{ $canContact ? '#inquiry-form' : '#contact' }}" class="btn btn-secondary">{{ __('Ask a question') }}</a>
                    </div>
                @endif
                @unless ($isPreview)
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('comparison.store', $listing) }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-small">
                            {{ __('Add to compare') }}
                        </button>
                    </form>
                    @auth
                        @if (Auth::user()->role === 'tenant')
                            @if ($listing->is_favorited ?? false)
                                <form method="POST" action="{{ route('tenant.favorites.destroy', $listing) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button data-favorite-button type="submit" aria-label="{{ __('Remove :title from favorites', ['title' => $listing->title]) }}" class="btn btn-secondary btn-small">
                                        {{ __('Saved') }}
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('tenant.favorites.store', $listing) }}">
                                    @csrf
                                    <button data-favorite-button type="submit" aria-label="{{ __('Save :title to favorites', ['title' => $listing->title]) }}" class="btn btn-secondary btn-small">
                                        {{ __('Save') }}
                                    </button>
                                </form>
                            @endif
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-secondary btn-small">{{ __('Sign in to save') }}</a>
                    @endauth
                </div>
                @endunless
                <h2 class="mt-5 border-t border-line-soft pt-4 text-lg font-bold text-brand">{{ __('Location and host') }}</h2>
                @if ($canSeeContactDetails)
                    <p class="mt-3 text-sm leading-6 text-body">{{ $listing->address }}</p>
                    <div class="mt-5 border-t border-line-soft pt-4">
                        <p class="text-sm text-muted">{{ __('Listed by') }}</p>
                        <p class="mt-1 font-semibold text-brand">{{ $listing->landlord->name }}</p>
                        @if ($listing->landlord->isVerifiedLandlord())
                            <x-verified-badge class="mt-2" />
                        @endif
                        @if ($listing->landlord->phone)
                            <p class="mt-1 text-sm text-body">{{ $listing->landlord->phone }}</p>
                        @endif
                    </div>
                @elseif (auth()->check())
                    <p class="mt-3 text-sm leading-6 text-muted">{{ __('Verify your email to see the exact address and landlord contact details.') }}</p>
                    <a href="{{ route('verification.notice') }}" class="btn btn-main mt-4">{{ __('Verify your email') }}</a>
                @else
                    <p class="mt-3 text-sm leading-6 text-muted">{{ __('Sign in to see the exact address and landlord contact details.') }}</p>
                    <a href="{{ route('login') }}" class="btn btn-main mt-4">{{ __('Log in to see details') }}</a>
                @endif
                <p class="mt-5 rounded-2xl bg-cream p-4 text-xs leading-5 text-muted">{{ __('Please verify availability and house rules directly with the landlord before making a decision.') }}</p>
                @if ($canReport)
                    @include('listings.report-form')
                @endif
            </aside>
        </div>
    </div>

    @if (! $isPreview && in_array(auth()->user()?->role, [null, 'tenant'], true))
        <div data-contact-bar class="fixed inset-x-0 bottom-0 z-40 flex h-16 items-center justify-between gap-4 border-t border-line bg-white px-4 shadow-[0_-8px_24px_rgba(18,63,66,0.08)] sm:hidden">
            <p class="min-w-0 truncate font-bold text-brand">
                @if ($listing->rooms->isNotEmpty())
                    ₱{{ number_format($listing->rooms->min('monthly_rent')) }}<span class="text-sm font-medium text-muted"> / {{ __('month') }}</span>
                @else
                    {{ $listing->title }}
                @endif
            </p>
            <a href="#contact" class="btn btn-main shrink-0">{{ __('Ask or visit') }}</a>
        </div>
    @endif
</x-public-layout>

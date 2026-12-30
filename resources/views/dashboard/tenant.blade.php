@if ($nextVisit)
    @php($visitListing = $nextVisit->listing)
    <section aria-labelledby="next-visit-heading" class="mb-6 overflow-hidden rounded-2xl border border-line bg-white shadow-sm sm:flex">
        <x-listing-thumbnail :photo="$visitListing->coverPhoto" class="h-44 w-full !rounded-none sm:h-auto sm:w-64" />
        <div class="flex min-w-0 flex-1 flex-col p-5 sm:p-6">
            <p id="next-visit-heading" class="eyebrow">{{ $nextVisit->status === 'confirmed' ? __('Next visit') : __('Next visit, waiting for the landlord') }}</p>
            <p class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ $nextVisit->requested_at->translatedFormat('l, M j, g:i A') }}</p>
            <p class="mt-2 font-semibold text-brand">{{ $visitListing->title }}@if ($nextVisit->room) · {{ $nextVisit->room->name }}@endif</p>
            <p class="mt-1 flex items-start gap-2 text-sm text-muted"><x-icon name="pin" class="text-gold-dark" />{{ $visitListing->address }}, {{ $visitListing->neighborhood }}</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $visitListing->latitude }},{{ $visitListing->longitude }}" target="_blank" rel="noopener noreferrer" class="btn btn-main btn-small">{{ __('Get directions') }}</a>
                @if ($visitListing->isPublished())
                    <a href="{{ route('listings.show', $visitListing->slug) }}" class="btn btn-secondary btn-small">{{ __('View listing') }}</a>
                @endif
            </div>
        </div>
    </section>
@endif

<div class="grid grid-cols-3 gap-2 sm:gap-4">
    <x-stat-tile href="#tenant-visits-heading" icon="calendar" :value="$upcomingVisitCount" :label="trans_choice('upcoming visit|upcoming visits', $upcomingVisitCount)" />
    <x-stat-tile :href="route('tenant.inquiries.index')" icon="message" :value="$newReplyCount" :label="trans_choice('new reply|new replies', $newReplyCount)" :is-urgent="$newReplyCount > 0" />
    <x-stat-tile :href="route('tenant.favorites.index')" icon="heart" :value="$savedCount" :label="trans_choice('saved room|saved rooms', $savedCount)" />
</div>

<div class="mt-5 flex flex-wrap gap-3">
    <a href="{{ route('listings.search') }}" class="btn btn-main">{{ __('Find a room') }}</a>
    <a href="{{ route('tenant.saved-searches.index') }}" class="btn btn-secondary">{{ __('Saved searches') }}</a>
</div>

@if ($savedListings->isNotEmpty())
    <section class="mt-8" aria-labelledby="saved-rooms-heading">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="saved-rooms-heading" class="text-lg font-bold text-brand">{{ __('Saved rooms') }}</h2>
            <a href="{{ route('tenant.favorites.index') }}" class="link">{{ __('See all saved rooms') }}</a>
        </div>
        <ul class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($savedListings as $listing)
                <li>
                    <a href="{{ route('listings.show', $listing->slug) }}" class="block h-full overflow-hidden rounded-2xl border border-line bg-white transition hover:border-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                        <x-listing-thumbnail :photo="$listing->coverPhoto" class="aspect-[4/3] w-full !rounded-none" />
                        <span class="block p-3">
                            @if ($listing->minimum_rent !== null)
                                <span class="block font-bold text-brand">₱{{ number_format($listing->minimum_rent) }}</span>
                            @endif
                            <span class="mt-0.5 block text-sm leading-snug text-muted">{{ $listing->title }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

<div class="mt-8 grid items-start gap-6 lg:grid-cols-2">
    <section class="rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="tenant-inquiries-heading">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="tenant-inquiries-heading" class="text-lg font-bold text-brand">{{ __('Your inquiries') }}</h2>
            @if ($tenantInquiries->isNotEmpty())
                <a href="{{ route('tenant.inquiries.index') }}" class="link">{{ __('See all messages') }}</a>
            @endif
        </div>
        @forelse ($tenantInquiries as $inquiry)
            @include('tenant.inquiries.card')
        @empty
            <x-empty-state class="mt-3" compact icon="message" heading="h3" :title="__('No messages yet.')" :text="__('You have not sent an inquiry yet. Open a listing to ask the landlord a question.')" />
        @endforelse
    </section>

    <section class="rounded-2xl border border-line bg-white p-5 sm:p-6" aria-labelledby="tenant-visits-heading">
        <h2 id="tenant-visits-heading" class="text-lg font-bold text-brand">{{ __('Your visit requests') }}</h2>
        <x-input-error :messages="$errors->get('attended')" class="mt-2" />
        @forelse ($tenantVisitRequests as $visitRequest)
            <article class="mt-3 rounded-2xl border border-line bg-paper p-4">
                @if ($visitRequest->listing->isPublished())
                    <a href="{{ route('listings.show', $visitRequest->listing->slug) }}" class="link">{{ $visitRequest->listing->title }}</a>
                @else
                    <p class="font-semibold text-brand">{{ $visitRequest->listing->title }}</p>
                    <p class="mt-1 text-xs text-danger">{{ __('This listing is not public right now.') }}</p>
                @endif
                <p class="mt-1 text-sm text-muted">{{ __('Requested :time', ['time' => $visitRequest->requested_at->format('M j, Y g:i A')]) }} · {{ __(ucfirst($visitRequest->status)) }}</p>
                @if ($visitRequest->message)
                    <p class="mt-2 text-sm leading-6 text-body">{{ $visitRequest->message }}</p>
                @endif
                @if ($visitRequest->canBeCancelled() || ($visitRequest->canBeRescheduled() && $visitRequest->listing->isPublished()))
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        @if ($visitRequest->canBeRescheduled() && $visitRequest->listing->isPublished())
                            <a href="{{ route('tenant.visit-requests.edit', $visitRequest) }}" class="btn btn-secondary btn-small">{{ __('Reschedule') }}</a>
                        @endif
                        @if ($visitRequest->canBeCancelled())
                            <form method="POST" action="{{ route('tenant.visit-requests.cancel', $visitRequest) }}" data-confirm="{{ __('Cancel this visit? The landlord will be notified.') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-small">{{ __('Cancel visit') }}</button>
                            </form>
                        @endif
                    </div>
                @endif
                <x-visit-attendance :visit-request="$visitRequest" class="mt-3" />
                @if ($visitRequest->tookPlace() && $visitRequest->listing->isPublished())
                    <a href="{{ route('listings.show', $visitRequest->listing->slug) }}#reviews" class="link mt-2 inline-block">{{ __('Review your visit') }}</a>
                @endif
            </article>
        @empty
            <x-empty-state class="mt-3" compact icon="calendar" heading="h3" :title="__('No visits yet')" :text="__('No visits requested yet. You can request a time from any listing page.')" />
        @endforelse
    </section>
</div>

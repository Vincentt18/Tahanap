<div class="grid gap-4 sm:grid-cols-3">
    @if ($nextVisit)
        <x-stat-tile
            href="#tenant-visits-heading"
            icon="calendar"
            :value="$nextVisit->requested_at->translatedFormat('M j, g:i A')"
            :label="($nextVisit->status === 'confirmed' ? __('Next visit') : __('Next visit, waiting for the landlord')).' · '.$nextVisit->listing->title"
        />
    @else
        <x-stat-tile :href="route('listings.search')" icon="calendar" :value="__('No visits yet')" :label="__('Find a place to visit')" />
    @endif
    <x-stat-tile :href="route('tenant.inquiries.index')" icon="message" :value="$newReplyCount" :label="trans_choice('new reply|new replies', $newReplyCount)" :is-urgent="$newReplyCount > 0" />
    <x-stat-tile :href="route('tenant.favorites.index')" icon="heart" :value="$savedCount" :label="trans_choice('saved room|saved rooms', $savedCount)" />
</div>

<div class="mt-5 flex flex-wrap gap-3">
    <a href="{{ route('listings.search') }}" class="inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">{{ __('Find a room') }}</a>
    <a href="{{ route('tenant.saved-searches.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Saved searches') }}</a>
</div>

<div class="mt-8 grid items-start gap-6 lg:grid-cols-2">
    <section class="rounded-3xl border border-[#e7e2d7] bg-white p-5 sm:p-6" aria-labelledby="tenant-inquiries-heading">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="tenant-inquiries-heading" class="text-lg font-bold text-[#123f42]">{{ __('Your inquiries') }}</h2>
            @if ($tenantInquiries->isNotEmpty())
                <a href="{{ route('tenant.inquiries.index') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('See all messages') }}</a>
            @endif
        </div>
        @forelse ($tenantInquiries as $inquiry)
            @include('tenant.inquiries.card')
        @empty
            <p class="mt-3 rounded-2xl bg-[#f7f5ef] p-4 text-sm leading-6 text-[#52676a]">{{ __('You have not sent an inquiry yet. Open a listing to ask the landlord a question.') }}</p>
        @endforelse
    </section>

    <section class="rounded-3xl border border-[#e7e2d7] bg-white p-5 sm:p-6" aria-labelledby="tenant-visits-heading">
        <h2 id="tenant-visits-heading" class="text-lg font-bold text-[#123f42]">{{ __('Your visit requests') }}</h2>
        <x-input-error :messages="$errors->get('attended')" class="mt-2" />
        @forelse ($tenantVisitRequests as $visitRequest)
            <article class="mt-3 rounded-2xl border border-[#e7e2d7] bg-[#fffefa] p-4">
                @if ($visitRequest->listing->isPublished())
                    <a href="{{ route('listings.show', $visitRequest->listing->slug) }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ $visitRequest->listing->title }}</a>
                @else
                    <p class="font-semibold text-[#123f42]">{{ $visitRequest->listing->title }}</p>
                    <p class="mt-1 text-xs text-[#8b3c2c]">{{ __('This listing is not public right now.') }}</p>
                @endif
                <p class="mt-1 text-sm text-[#52676a]">{{ __('Requested :time', ['time' => $visitRequest->requested_at->format('M j, Y g:i A')]) }} · {{ __(ucfirst($visitRequest->status)) }}</p>
                @if ($visitRequest->message)
                    <p class="mt-2 text-sm leading-6 text-[#40575a]">{{ $visitRequest->message }}</p>
                @endif
                @if ($visitRequest->canBeCancelled() || ($visitRequest->canBeRescheduled() && $visitRequest->listing->isPublished()))
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        @if ($visitRequest->canBeRescheduled() && $visitRequest->listing->isPublished())
                            <a href="{{ route('tenant.visit-requests.edit', $visitRequest) }}" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Reschedule') }}</a>
                        @endif
                        @if ($visitRequest->canBeCancelled())
                            <form method="POST" action="{{ route('tenant.visit-requests.cancel', $visitRequest) }}" data-confirm="{{ __('Cancel this visit? The landlord will be notified.') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl px-3 py-2 text-sm font-semibold text-[#8b3c2c] hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Cancel visit') }}</button>
                            </form>
                        @endif
                    </div>
                @endif
                <x-visit-attendance :visit-request="$visitRequest" class="mt-3" />
                @if ($visitRequest->tookPlace() && $visitRequest->listing->isPublished())
                    <a href="{{ route('listings.show', $visitRequest->listing->slug) }}#reviews" class="mt-2 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Review your visit') }}</a>
                @endif
            </article>
        @empty
            <p class="mt-3 rounded-2xl bg-[#f7f5ef] p-4 text-sm leading-6 text-[#52676a]">{{ __('No visits requested yet. You can request a time from any listing page.') }}</p>
        @endforelse
    </section>
</div>

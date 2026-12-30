@unless ($user->isVerifiedLandlord())
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#fbf4e8] p-4 text-sm leading-6 text-[#5b482e]">
        <p>{{ __('Tenants trust verified landlords more. It only takes a photo of one document.') }}</p>
        <a href="{{ route('landlord.verification.show') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Get a verified badge') }}</a>
    </div>
@endunless

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-stat-tile :href="route('landlord.inquiries.index')" icon="message" :value="$newInquiryCount" :label="trans_choice('new inquiry|new inquiries', $newInquiryCount)" :is-urgent="$newInquiryCount > 0" />
    <x-stat-tile :href="route('landlord.inquiries.index')" icon="users" :value="$newReplyCount" :label="trans_choice('new reply|new replies', $newReplyCount)" :is-urgent="$newReplyCount > 0" />
    <x-stat-tile :href="route('landlord.inquiries.index').'#visits-heading'" icon="calendar" :value="$visitsToConfirmCount" :label="trans_choice('visit to confirm|visits to confirm', $visitsToConfirmCount)" :is-urgent="$visitsToConfirmCount > 0" />
    <x-stat-tile :href="$listingsWithoutPhotosCount > 0 ? '#photos-heading' : route('landlord.listings.index')" icon="camera" :value="$listingsWithoutPhotosCount" :label="trans_choice('listing with no photos|listings with no photos', $listingsWithoutPhotosCount)" :is-urgent="$listingsWithoutPhotosCount > 0" />
</div>

<div class="mt-5 flex flex-wrap gap-3">
    @if ($listingCount > 0)
        <a href="{{ route('landlord.listings.index') }}" class="inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">{{ __('Manage your listings') }}</a>
        <a href="{{ route('landlord.listings.create') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Add a listing') }}</a>
    @else
        <a href="{{ route('landlord.listings.create') }}" class="inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">{{ __('Create your first listing') }}</a>
    @endif
</div>

<div class="mt-8 grid items-start gap-6 lg:grid-cols-2">
    <section class="rounded-3xl border border-[#e7e2d7] bg-white p-5 sm:p-6" aria-labelledby="new-inquiries-heading">
        <h2 id="new-inquiries-heading" class="text-lg font-bold text-[#123f42]">{{ __('New inquiries') }}</h2>
        @forelse ($newInquiries as $inquiry)
            <article class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#f7f5ef] p-4">
                <div class="min-w-0 flex-1 basis-48">
                    <h3 class="font-semibold text-[#123f42]">{{ $inquiry->tenant->name }}</h3>
                    <p class="text-sm text-[#52676a]">{{ $inquiry->listing->title }} · {{ $inquiry->created_at->diffForHumans() }}</p>
                    <p class="mt-1 break-words text-sm text-[#40575a]">{{ Str::limit($inquiry->message, 90) }}</p>
                </div>
                <a href="{{ route('inquiries.show', $inquiry) }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Reply') }}</a>
            </article>
        @empty
            <p class="mt-3 rounded-2xl bg-[#f7f5ef] p-4 text-sm leading-6 text-[#52676a]">{{ __('No new inquiries right now.') }}</p>
        @endforelse
    </section>

    <section class="rounded-3xl border border-[#e7e2d7] bg-white p-5 sm:p-6" aria-labelledby="visits-to-confirm-heading">
        <h2 id="visits-to-confirm-heading" class="text-lg font-bold text-[#123f42]">{{ __('Visits to confirm') }}</h2>
        @forelse ($visitsToConfirm as $visitRequest)
            <article class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#f7f5ef] p-4">
                <div class="min-w-0 flex-1 basis-48">
                    <h3 class="font-semibold text-[#123f42]">{{ $visitRequest->requested_at->translatedFormat('D, M j, g:i A') }}</h3>
                    <p class="text-sm text-[#52676a]">{{ $visitRequest->tenant->name }} · {{ $visitRequest->listing->title }}</p>
                </div>
                <a href="{{ route('landlord.inquiries.index') }}#visits-heading" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Respond') }}</a>
            </article>
        @empty
            <p class="mt-3 rounded-2xl bg-[#f7f5ef] p-4 text-sm leading-6 text-[#52676a]">{{ __('No visits are waiting for your answer.') }}</p>
        @endforelse
    </section>

    @if ($listingsWithoutPhotos->isNotEmpty())
        <section class="rounded-3xl border border-[#e7e2d7] bg-white p-5 sm:p-6 lg:col-span-2" aria-labelledby="photos-heading">
            <h2 id="photos-heading" class="text-lg font-bold text-[#123f42]">{{ __('Listings with no photos') }}</h2>
            <p class="mt-1 text-sm text-[#52676a]">{{ __('Tenants look at photos first. Even two or three help.') }}</p>
            @foreach ($listingsWithoutPhotos as $listing)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#f7f5ef] p-4">
                    <p class="font-semibold text-[#123f42]">{{ $listing->title }}</p>
                    <a href="{{ route('landlord.listings.edit', $listing) }}#photos" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Add photos') }}</a>
                </div>
            @endforeach
        </section>
    @endif
</div>

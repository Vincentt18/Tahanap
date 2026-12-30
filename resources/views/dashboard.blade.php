<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __($roleTitle) }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Your Tahanap account') }}</h1>
            </div>
            <a href="{{ route('profile.edit') }}" class="rounded-xl border border-[#d6d2c8] bg-white px-4 py-2 text-sm font-semibold text-[#123f42] transition hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                {{ __('Account settings') }}
            </a>
        </div>
    </x-slot>

    <div class="py-10 sm:py-14">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <x-flash-status class="mb-6" />
            <div class="rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-[0_16px_50px_rgba(18,63,66,0.06)] sm:p-9">
                <p class="text-sm font-medium text-[#52676a]">{{ __('Signed in as') }}</p>
                <h2 class="mt-1 text-2xl font-bold text-[#123f42]">{{ $user->name }}</h2>
                <p class="mt-2 text-[#52676a]">{{ $user->email }}</p>

                @if ($user->role === 'landlord')
                    <div class="mt-6 rounded-2xl bg-[#fbf4e8] p-4 text-sm leading-6 text-[#5b482e]">
                        <span class="font-semibold text-[#123f42]">{{ __('Landlord verification:') }}</span>
                        {{ $user->landlord_verified_at ? __('Verified') : __('Not verified') }}.
                        {{ __('Listings from landlords are reviewed before publication.') }}
                    </div>
                    @unless ($user->landlord_verified_at)
                        <a href="{{ route('landlord.verification.show') }}" class="mt-3 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Get a verified badge') }}</a><br>
                    @endunless
                    <a href="{{ route('landlord.listings.index') }}" class="mt-6 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">
                        {{ __('Manage your listings') }}
                    </a>
                    <a href="{{ route('landlord.inquiries.index') }}" class="mt-3 inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                        {{ __('Inquiries and visits') }}
                    </a>
                    <a href="{{ route('landlord.statistics') }}" class="mt-3 inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Statistics') }}</a>
                @elseif ($user->role === 'admin')
                    <p class="mt-6 max-w-2xl text-sm leading-6 text-[#52676a]">{{ __('Review landlord-submitted listings before they become visible to room seekers.') }}</p>
                    <a href="{{ route('admin.listings.index') }}" class="mt-6 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">
                        {{ __('Review pending listings') }}
                    </a>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a href="{{ route('admin.users.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Manage users') }}</a>
                        <a href="{{ route('admin.verifications.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Landlord verifications') }}</a>
                        <a href="{{ route('admin.reference-points.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Manage reference points') }}</a>
                        <a href="{{ route('admin.featured.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Featured listings') }}</a>
                        <a href="{{ route('admin.reports.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Reported listings') }}</a>
                    </div>
                @else
                    <p class="mt-6 max-w-2xl text-sm leading-6 text-[#52676a]">
                        {{ __('Your account is ready. Use account settings to keep your profile up to date; Tahanap keeps your personal details private from public listing pages.') }}
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('listings.search') }}" class="inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Find a room') }}</a>
                        <a href="{{ route('tenant.favorites.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Your favorites') }}</a>
                        <a href="{{ route('tenant.saved-searches.index') }}" class="inline-flex rounded-xl border border-[#d6d2c8] bg-white px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Saved searches') }}</a>
                    </div>
                @endif

                @if ($user->role === 'tenant')
                    <div class="mt-8 grid gap-6 border-t border-[#eeeae2] pt-6 lg:grid-cols-2">
                        <section aria-labelledby="tenant-inquiries-heading">
                            <h2 id="tenant-inquiries-heading" class="text-lg font-bold text-[#123f42]">{{ __('Your inquiries') }}</h2>
                            @forelse ($tenantInquiries as $inquiry)
                                <article class="mt-3 rounded-2xl border border-[#e7e2d7] bg-[#fffefa] p-4">
                                    @if ($inquiry->listing->isPublished())
                                        <a href="{{ route('listings.show', $inquiry->listing->slug) }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ $inquiry->listing->title }}</a>
                                    @else
                                        <p class="font-semibold text-[#123f42]">{{ $inquiry->listing->title }}</p>
                                        <p class="mt-1 text-xs text-[#8b3c2c]">{{ __('This listing is not public right now.') }}</p>
                                    @endif
                                    <p class="mt-1 text-sm text-[#52676a]">{{ __('Status: :status', ['status' => __(ucfirst($inquiry->status))]) }} · {{ $inquiry->created_at->format('M j, Y') }}</p>
                                    <p class="mt-2 text-sm leading-6 text-[#40575a]">{{ $inquiry->message }}</p>
                                    <a href="{{ route('inquiries.show', $inquiry) }}" class="mt-2 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ trans_choice('View conversation (:count reply)|View conversation (:count replies)', $inquiry->replies_count) }}</a>
                                </article>
                            @empty
                                <p class="mt-3 rounded-2xl bg-[#f7f5ef] p-4 text-sm leading-6 text-[#52676a]">{{ __('You have not sent an inquiry yet. Open a listing to ask the landlord a question.') }}</p>
                            @endforelse
                        </section>

                        <section aria-labelledby="tenant-visits-heading">
                            <h2 id="tenant-visits-heading" class="text-lg font-bold text-[#123f42]">{{ __('Your visit requests') }}</h2>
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
                                    @if ($visitRequest->status === 'confirmed' && $visitRequest->requested_at->isPast() && $visitRequest->listing->isPublished())
                                        <a href="{{ route('listings.show', $visitRequest->listing->slug) }}#reviews" class="mt-2 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Review your visit') }}</a>
                                    @endif
                                </article>
                            @empty
                                <p class="mt-3 rounded-2xl bg-[#f7f5ef] p-4 text-sm leading-6 text-[#52676a]">{{ __('No visits requested yet. You can request a time from any listing page.') }}</p>
                            @endforelse
                        </section>
                    </div>
                @endif

                <div class="mt-8 border-t border-[#eeeae2] pt-5">
                    <a href="{{ route('privacy') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Review the Privacy Notice') }}</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Listing approval queue') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @if ($selectedListing)
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[19rem_minmax(0,1fr)]">
                <div class="{{ $hasChosenListing ? 'max-lg:hidden' : '' }}">
                    <p class="mb-3 text-sm text-muted">{{ trans_choice(':count listing waiting|:count listings waiting', $listings->total()) }}</p>
                    <ul class="divide-y divide-line-soft overflow-hidden rounded-2xl border border-line bg-white shadow-sm">
                        @foreach ($listings as $queuedListing)
                            @php($isSelected = $queuedListing->is($selectedListing))
                            <li>
                                <a href="{{ route('admin.listings.index', [...request()->only('page'), 'listing' => $queuedListing->id]) }}" @if ($isSelected) aria-current="true" @endif class="flex items-center gap-3 p-3 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold {{ $isSelected ? 'lg:bg-brand-soft' : 'hover:bg-cream' }}">
                                    <x-listing-thumbnail :photo="$queuedListing->coverPhoto" class="h-14 w-14" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-brand">{{ $queuedListing->title }}</span>
                                        <span class="block truncate text-xs text-muted">{{ $queuedListing->landlord->name }}</span>
                                        <span class="block text-xs text-muted">{{ __('Submitted :time', ['time' => $queuedListing->created_at->diffForHumans()]) }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4">{{ $listings->links() }}</div>
                </div>
                @php($listing = $selectedListing)
                <div class="min-w-0">
                    @if ($hasChosenListing)
                        <a href="{{ route('admin.listings.index', request()->only('page')) }}" class="link mb-4 inline-block lg:hidden">← {{ __('Back to the queue') }}</a>
                    @endif
                    <article id="review" class="min-w-0 scroll-mt-4 rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-7 {{ $hasChosenListing ? '' : 'max-lg:hidden' }}">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <span class="rounded-full bg-warn-soft px-3 py-1 text-xs font-semibold text-warn">{{ __('Pending review') }}</span>
                                <h2 class="mt-3 text-xl font-bold text-brand">{{ $listing->title }}</h2>
                                <p class="mt-1 text-sm text-muted">{{ $listing->neighborhood }} · {{ __('Submitted :time', ['time' => $listing->created_at->diffForHumans()]) }}</p>
                                <p class="mt-2 text-sm text-muted">{{ __('Landlord: :name (:email)', ['name' => $listing->landlord->name, 'email' => $listing->landlord->email]) }}</p>
                                <a href="{{ route('listings.show', $listing->slug) }}" class="link mt-2 inline-block">{{ __('Preview public page') }}</a>
                            </div>
                        </div>

                        @include('admin.listings.warnings')

                        <p class="mt-5 whitespace-pre-line text-sm leading-6 text-body">{{ $listing->description }}</p>

                        @if ($listing->photos->isNotEmpty())
                            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach ($listing->photos as $photo)
                                    <img src="{{ $photo->thumbnailUrl() }}" loading="lazy" alt="{{ $photo->alt_text ?? $listing->title }}" class="aspect-[4/3] w-full rounded-2xl object-cover">
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-5 overflow-x-auto">
                            <table class="w-full min-w-[36rem] text-left text-sm">
                                <thead class="text-xs uppercase tracking-wide text-muted">
                                    <tr><th class="pb-2 pe-4">{{ __('Room') }}</th><th class="pb-2 pe-4">{{ __('Type') }}</th><th class="pb-2 pe-4">{{ __('Rent') }}</th><th class="pb-2 pe-4">{{ __('Deposit') }}</th><th class="pb-2 pe-4">{{ __('Move-in cost') }}</th><th class="pb-2 pe-4">{{ __('Availability') }}</th></tr>
                                </thead>
                                <tbody>
                                    @forelse ($listing->rooms as $room)
                                        <tr class="border-t border-line-soft">
                                            <td class="py-2 pe-4 font-medium text-brand">{{ $room->name }}</td>
                                            <td class="py-2 pe-4">{{ __(ucfirst($room->room_type)) }}</td>
                                            <td class="py-2 pe-4">₱{{ number_format($room->monthly_rent) }} / {{ __('month') }}</td>
                                            <td class="py-2 pe-4">₱{{ number_format($room->deposit) }}</td>
                                            <td class="py-2 pe-4">₱{{ number_format($room->moveInCost()) }}</td>
                                            <td class="py-2 pe-4"><x-room-availability :room="$room" /></td>
                                        </tr>
                                        <tr>
                                            <td colspan="6" class="pb-3 text-muted"><p class="sticky left-0 w-fit max-w-[calc(100vw-5rem)] leading-6"><span class="font-medium text-brand">{{ __('House rules') }}:</span> {{ implode(' · ', $room->allRules()) }}</p></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="py-3 text-danger">{{ __('No rooms added yet. Ask the landlord to add room information before publication.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6 border-t border-line-soft pt-5">
                            <form method="POST" action="{{ route('admin.listings.reject', $listing) }}">
                                @csrf
                                <label for="reason-{{ $listing->id }}" class="block text-sm font-semibold text-brand">{{ __('Feedback if changes are needed') }}</label>
                                <textarea id="reason-{{ $listing->id }}" name="rejection_reason" rows="2" minlength="10" maxlength="1000" required placeholder="{{ __('Explain what the landlord should update.') }}" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ old('rejection_reason') }}</textarea>
                                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-1" />
                                <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                                    <button type="submit" class="btn btn-danger">{{ __('Request changes') }}</button>
                                    @if ($listing->rooms->isNotEmpty())
                                        <button type="submit" form="approve-{{ $listing->id }}" class="btn btn-main">{{ __('Approve listing') }}</button>
                                    @endif
                                </div>
                            </form>
                            @if ($listing->rooms->isNotEmpty())
                                <form id="approve-{{ $listing->id }}" method="POST" action="{{ route('admin.listings.approve', $listing) }}" @if ($check['warnings'] !== []) data-confirm="{{ __('This listing has warning signs. Approve it anyway?') }}" @endif>
                                    @csrf
                                </form>
                            @else
                                <p class="mt-3 text-end text-sm text-muted">{{ __('Approval is available after room details are added.') }}</p>
                            @endif
                        </div>
                    </article>
                </div>
            </div>
        @else
            <x-empty-state icon="check" :title="__('The approval queue is clear.')" :text="__('New landlord submissions will appear here.')" :href="route('dashboard')" :action="__('Go to dashboard')" />
        @endif
    </div>
</x-app-layout>

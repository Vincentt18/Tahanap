<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Landlord workspace') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Your listings') }}</h1>
            </div>
            <a href="{{ route('landlord.listings.create') }}" class="btn btn-main">
                {{ __('Add a listing') }}
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($listings as $listing)
            <article class="mb-3 rounded-2xl border border-line bg-white p-4 shadow-sm sm:flex sm:items-center sm:gap-5">
                <div class="flex min-w-0 flex-1 gap-4">
                <x-listing-thumbnail :photo="$listing->coverPhoto" class="h-20 w-20 sm:w-28" />
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="break-words text-lg font-bold text-brand">{{ $listing->title }}</h2>
                        <x-listing-status :status="$listing->status" />
                    </div>
                    @if ($listing->status === 'approved' && ($listing->paused_at || $listing->availability_reminded_at))
                        <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                            @if ($listing->paused_at)
                                <p class="font-semibold text-danger">{{ __('Hidden from tenants') }}</p>
                            @elseif ($listing->availability_reminded_at)
                                <p class="font-semibold text-warn">{{ __('Still available? Please answer by :date.', ['date' => $listing->availability_reminded_at->addDays(\App\Models\Listing::AVAILABILITY_ANSWER_DAYS)->format('M j')]) }}</p>
                            @endif
                            @if ($listing->paused_at || $listing->availability_reminded_at)
                                <form method="POST" action="{{ route('landlord.listings.availability', $listing) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_available" value="1">
                                    <button type="submit" class="btn btn-main btn-small">{{ $listing->paused_at ? __('Show to tenants') : __('Yes, still available') }}</button>
                                </form>
                            @endif
                        </div>
                    @endif
                    <ul class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                        <li>{{ $listing->neighborhood }}</li>
                        <li class="font-semibold text-brand">{{ $listing->rooms->isEmpty() ? __('No rooms yet') : __('From ₱:amount', ['amount' => number_format($listing->rooms->min('monthly_rent'))]) }}</li>
                        @if ($listing->rooms->contains('room_type', 'shared'))
                            <li>{{ trans_choice(':count free bed|:count free beds', $listing->freeBedCount()) }}</li>
                        @endif
                        <li>{{ trans_choice(':count room|:count rooms', $listing->rooms_count) }}</li>
                        <li>{{ trans_choice(':count photo|:count photos', $listing->photos_count) }}</li>
                        <li>{{ trans_choice(':count view|:count views', $listing->view_count) }}</li>
                    </ul>
                    @if ($listing->rejection_reason)
                        <p class="mt-2 text-sm text-danger">{{ __('Review feedback: :reason', ['reason' => $listing->rejection_reason]) }}</p>
                    @endif
                </div>
                </div>
                <div class="mt-4 flex shrink-0 flex-wrap items-center gap-3 sm:mt-0">
                    <a href="{{ route('listings.show', $listing->slug) }}" class="link">{{ $listing->isPublished() ? __('View') : __('Preview') }}</a>
                    <a href="{{ route('landlord.listings.edit', $listing) }}" class="btn btn-secondary btn-small">{{ __('Manage') }}</a>
                    <div class="ms-auto sm:ms-0"><x-dropdown>
                        <x-slot name="trigger">
                            <button type="button" x-bind:aria-expanded="open" aria-label="{{ __('More actions for :title', ['title' => $listing->title]) }}" class="grid h-11 w-11 place-items-center rounded-xl text-brand hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold"><x-icon name="more" /></button>
                        </x-slot>
                        <x-slot name="content">
                            <x-dropdown-link :href="route('landlord.listings.visiting-hours.edit', $listing)">{{ __('Visiting hours') }}</x-dropdown-link>
                            @if ($listing->status === 'approved' && ! $listing->paused_at)
                                <form method="POST" action="{{ route('landlord.listings.availability', $listing) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_available" value="0">
                                    <button type="submit" class="menu-item">{{ __('Hide from tenants') }}</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('landlord.listings.destroy', $listing) }}" data-confirm="{{ __('Delete this listing, its rooms, and its photos?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="menu-item border-t border-line-soft !text-danger">{{ __('Delete listing') }}</button>
                            </form>
                        </x-slot>
                    </x-dropdown></div>
                </div>
            </article>
        @empty
            <x-empty-state icon="home" :title="__('Your first listing starts here.')" :text="__('Share a few details about your place and it will be queued for review.')" :href="route('landlord.listings.create')" :action="__('Create a listing')" />
        @endforelse

        <div class="mt-6">{{ $listings->links() }}</div>
    </div>
</x-app-layout>

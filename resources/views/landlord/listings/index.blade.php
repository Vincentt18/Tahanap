<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Landlord workspace') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Your listings') }}</h1>
            </div>
            <a href="{{ route('landlord.listings.create') }}" class="inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">
                {{ __('Add a listing') }}
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        @forelse ($listings as $listing)
            <article class="mb-4 rounded-2xl border border-[#e7e2d7] bg-white p-5 shadow-sm sm:flex sm:items-center sm:justify-between sm:gap-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="truncate text-lg font-bold text-[#123f42]">{{ $listing->title }}</h2>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ match ($listing->status) { 'approved' => 'bg-[#eaf4ed] text-[#24543e]', 'rejected' => 'bg-[#fff0ec] text-[#8b3c2c]', default => 'bg-[#fbf4e8] text-[#76501d]'} }}">
                            {{ __(ucfirst($listing->status)) }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-[#52676a]">{{ $listing->neighborhood }} · {{ trans_choice(':count room|:count rooms', $listing->rooms_count) }} · {{ trans_choice(':count photo|:count photos', $listing->photos_count) }}</p>
                    @if ($listing->rejection_reason)
                        <p class="mt-2 text-sm text-[#8b3c2c]">{{ __('Review feedback: :reason', ['reason' => $listing->rejection_reason]) }}</p>
                    @endif
                </div>
                <div class="mt-4 flex shrink-0 items-center gap-3 sm:mt-0">
                    <a href="{{ route('listings.show', $listing->slug) }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ $listing->status === 'approved' ? __('View') : __('Preview') }}</a>
                    <a href="{{ route('landlord.listings.edit', $listing) }}" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] transition hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Manage') }}</a>
                    <form method="POST" action="{{ route('landlord.listings.destroy', $listing) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this listing, its rooms, and its photos?')) }})">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl px-3 py-2 text-sm font-semibold text-[#8b3c2c] transition hover:bg-[#fff0ec] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Delete') }}</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center">
                <p class="text-lg font-semibold text-[#123f42]">{{ __('Your first listing starts here.') }}</p>
                <p class="mt-2 text-sm text-[#52676a]">{{ __('Share a few details about your place and it will be queued for review.') }}</p>
                <a href="{{ route('landlord.listings.create') }}" class="mt-5 inline-flex rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Create a listing') }}</a>
            </div>
        @endforelse

        <div class="mt-6">{{ $listings->links() }}</div>
    </div>
</x-app-layout>

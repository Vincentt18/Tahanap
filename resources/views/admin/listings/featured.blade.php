<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Featured listings') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <p class="mb-5 text-sm text-[#52676a]">{{ __('The home page shows up to :max featured listings with an available room.', ['max' => \App\Models\Listing::MAX_FEATURED]) }}</p>
        @error('is_featured')
            <div role="alert" class="mb-6 rounded-2xl border border-[#e2b9ae] bg-[#fff0ec] px-4 py-3 text-sm text-[#8b3c2c]">{{ $message }}</div>
        @enderror

        @forelse ($listings as $listing)
            <article class="mb-3 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#e7e2d7] bg-white p-5 shadow-sm">
                <div>
                    <h2 class="font-bold text-[#123f42]"><a href="{{ route('listings.show', $listing->slug) }}" class="underline decoration-[#c57d2a] underline-offset-2">{{ $listing->title }}</a></h2>
                    <p class="mt-1 text-sm text-[#52676a]">{{ $listing->neighborhood }} · {{ $listing->landlord->name }}</p>
                    @unless ($listing->has_available_room)
                        <p class="mt-1 text-sm text-[#8b3c2c]">{{ __('No available room, so it will not appear on the home page.') }}</p>
                    @endunless
                </div>
                <form method="POST" action="{{ route('admin.featured.update', $listing) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_featured" value="{{ $listing->is_featured ? 0 : 1 }}">
                    <button type="submit" class="rounded-xl px-4 py-2 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] {{ $listing->is_featured ? 'border border-[#d6d2c8] text-[#8b3c2c]' : 'bg-[#123f42] text-white' }}">{{ $listing->is_featured ? __('Remove from home page') : __('Feature on home page') }}</button>
                </form>
            </article>
        @empty
            <p class="rounded-3xl border border-dashed border-[#cfc9bc] bg-white px-6 py-14 text-center text-sm text-[#52676a]">{{ __('Approved listings will appear here.') }}</p>
        @endforelse

        <div class="mt-6">{{ $listings->links() }}</div>
    </div>
</x-app-layout>

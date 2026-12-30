<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Featured listings') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <p class="mb-5 text-sm text-muted">{{ __('The home page shows up to :max featured listings with an available room.', ['max' => \App\Models\Listing::MAX_FEATURED]) }}</p>
        @error('is_featured')
            <div role="alert" class="mb-6 rounded-2xl border border-danger-line bg-danger-soft px-4 py-3 text-sm text-danger">{{ $message }}</div>
        @enderror

        @forelse ($listings as $listing)
            <article class="mb-3 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-white p-5 shadow-sm">
                <div>
                    <h2 class="font-bold text-brand"><a href="{{ route('listings.show', $listing->slug) }}" class="underline decoration-gold underline-offset-2">{{ $listing->title }}</a></h2>
                    <p class="mt-1 text-sm text-muted">{{ $listing->neighborhood }} · {{ $listing->landlord->name }}</p>
                    @unless ($listing->has_available_room)
                        <p class="mt-1 text-sm text-danger">{{ __('No available room, so it will not appear on the home page.') }}</p>
                    @endunless
                </div>
                <form method="POST" action="{{ route('admin.featured.update', $listing) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_featured" value="{{ $listing->is_featured ? 0 : 1 }}">
                    <button type="submit" class="btn btn-small {{ $listing->is_featured ? 'btn-danger' : 'btn-main' }}">{{ $listing->is_featured ? __('Remove from home page') : __('Feature on home page') }}</button>
                </form>
            </article>
        @empty
            <x-empty-state icon="list" heading="p" :title="__('Approved listings will appear here.')" :href="route('dashboard')" :action="__('Go to dashboard')" />
        @endforelse

        <div class="mt-6">{{ $listings->links() }}</div>
    </div>
</x-app-layout>

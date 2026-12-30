<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ __('Landlord workspace') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Manage listing') }}</h1>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $listing->status === 'approved' ? 'bg-[#eaf4ed] text-[#24543e]' : ($listing->status === 'rejected' ? 'bg-[#fff0ec] text-[#8b3c2c]' : 'bg-[#fbf4e8] text-[#76501d]') }}">
                {{ __(ucfirst($listing->status)) }}
            </span>
            <a href="{{ route('listings.show', $listing->slug) }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ $listing->isPublished() ? __('View public page') : __('Preview public page') }}</a>
            <a href="{{ route('landlord.listings.visiting-hours.edit', $listing) }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Visiting hours') }}</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status />

        @if ($listing->rejection_reason)
            <div class="rounded-2xl border border-[#f1c8bd] bg-[#fff0ec] p-4 text-sm leading-6 text-[#77392c]">
                <span class="font-semibold">{{ __('Admin feedback:') }}</span> {{ $listing->rejection_reason }}
            </div>
        @endif

        <form x-data="listingForm({{ Js::from([
            'canSaveEarly' => true,
            'labels' => [
                'steps' => collect([__('Details'), __('Location'), __('Amenities'), __('Photos'), __('Review')])->map(fn (string $name, int $index): string => __('Step :number of :total: :name', ['number' => $index + 1, 'total' => 5, 'name' => $name])),
                'none' => __('None'),
                'pinSet' => __('Pin placed on the map'),
                'pinMissing' => __('Place the pin on the map to show where your place is.'),
            ],
        ]) }})" x-on:submit="submit($event)" method="POST" action="{{ route('landlord.listings.update', $listing) }}" enctype="multipart/form-data" class="space-y-6 rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @method('PUT')
            @include('landlord.listings.form', ['listing' => $listing])
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[#eeeae2] pt-5">
                <p class="text-sm text-[#52676a]">{{ __('Changes to the name, description, location, photos, or tour need admin review. Amenity and room changes on an approved listing go live right away.') }}</p>
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ $listing->status === 'approved' ? __('Save changes') : __('Save and resubmit for review') }}</button>
            </div>
        </form>

        <section class="rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-[#123f42]">{{ __('Listing photos and tour') }}</h2>
                    <p class="mt-1 text-sm text-[#52676a]">{{ __('Photos are limited to 5 MB each. The optional 360° panorama can be replaced in the listing form above.') }}</p>
                </div>
            </div>
            @if ($listing->photos->isNotEmpty())
                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($listing->photos as $photo)
                        <div class="overflow-hidden rounded-2xl border border-[#e7e2d7]">
                            <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->alt_text ?? $listing->title }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            <div class="flex items-center justify-between gap-2 px-3 py-2">
                                @if ($photo->is_cover)
                                    <span class="text-xs font-semibold text-[#24543e]">{{ __('Cover photo') }}</span>
                                @elseif ($photo->kind === 'panorama')
                                    <span class="text-xs font-semibold text-[#123f42]">{{ __('360° tour image') }}</span>
                                @else
                                    <span class="text-xs text-[#52676a]">{{ __('Photo') }}</span>
                                @endif
                                <form method="POST" action="{{ route('landlord.listings.photos.destroy', [$listing, $photo]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-[#8b3c2c] underline underline-offset-2">{{ __('Remove') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 rounded-2xl bg-[#f7f5ef] p-4 text-sm text-[#52676a]">{{ __('No photos yet. Add them using the upload field above.') }}</p>
            @endif
        </section>

        <section class="rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-[#123f42]">{{ __('Rooms and availability') }}</h2>
                    <p class="mt-1 text-sm text-[#52676a]">{{ __('Manage rent, capacity, house policy, and availability per room.') }}</p>
                </div>
                <a href="{{ route('landlord.listings.rooms.create', $listing) }}" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] transition hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Add a room') }}</a>
            </div>

            @forelse ($listing->rooms as $room)
                <article class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#f7f5ef] p-4">
                    <div>
                        <h3 class="font-semibold text-[#123f42]">{{ $room->name }}</h3>
                        <p class="mt-1 text-sm text-[#52676a]">₱{{ number_format($room->monthly_rent) }} / {{ __('month') }} · {{ __(ucfirst($room->room_type)) }} · {{ $room->is_available ? __('Available') : __('Not available') }}</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('landlord.listings.rooms.edit', [$listing, $room]) }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('landlord.listings.rooms.destroy', [$listing, $room]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-semibold text-[#8b3c2c] underline underline-offset-2">{{ __('Remove') }}</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="mt-4 rounded-2xl bg-[#f7f5ef] p-4 text-sm text-[#52676a]">{{ __('Add at least one room so tenants can understand your rental options.') }}</p>
            @endforelse
        </section>
    </div>
</x-app-layout>

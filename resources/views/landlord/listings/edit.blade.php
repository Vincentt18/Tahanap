<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ __('Landlord workspace') }}</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Manage listing') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <x-listing-status :status="$listing->status" />
                <a href="{{ route('listings.show', $listing->slug) }}" class="link">{{ $listing->isPublished() ? __('View public page') : __('Preview public page') }}</a>
                <a href="{{ route('landlord.listings.visiting-hours.edit', $listing) }}" class="link">{{ __('Visiting hours') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status />

        @if ($listing->rejection_reason)
            <div class="rounded-2xl border border-danger-line bg-danger-soft p-4 text-sm leading-6 text-danger">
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
        ]) }})" x-on:submit="submit($event)" method="POST" action="{{ route('landlord.listings.update', $listing) }}" enctype="multipart/form-data" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
            @csrf
            @method('PUT')
            <div class="space-y-6 rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
                @include('landlord.listings.form', ['listing' => $listing])
                <p class="text-sm text-muted">{{ __('Changes to the name, description, location, photos, or tour need admin review. Amenity and room changes on an approved listing go live right away.') }}</p>
            </div>
            @include('landlord.listings.card-preview', ['listing' => $listing])
        </form>

        @php($images = $listing->photos->where('kind', 'image')->values())
        <section id="listing-photos" class="scroll-mt-4 rounded-2xl border border-line bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-xl font-bold text-brand">{{ __('Listing photos and tour') }}</h2>
            <p class="mt-1 text-sm text-muted">{{ __('Photos are limited to 5 MB each. The optional 360° panorama can be replaced in the listing form above.') }}</p>
            @if ($images->count() > 1)
                <p class="mt-1 text-sm text-muted">{{ __('The first photo is the cover. Use the arrows to change the order. A new order goes live right away.') }}</p>
            @endif
            @if ($listing->photos->isNotEmpty())
                <ul class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($images->concat($listing->photos->where('kind', 'panorama')) as $photo)
                        <li class="flex flex-col overflow-hidden rounded-2xl border border-line">
                            <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->alt_text ?? $listing->title }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                            <div class="flex flex-1 flex-col justify-between gap-2 p-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    @if ($photo->is_cover)
                                        <span class="text-xs font-semibold text-good">{{ __('Cover photo') }}</span>
                                    @elseif ($photo->kind === 'panorama')
                                        <span class="text-xs font-semibold text-brand">{{ __('360° tour image') }}</span>
                                    @else
                                        <span class="text-xs text-muted">{{ __('Photo :number', ['number' => $loop->iteration]) }}</span>
                                    @endif
                                    <form method="POST" action="{{ route('landlord.listings.photos.destroy', [$listing, $photo]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-danger underline underline-offset-2">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                                @if ($photo->kind === 'image' && $images->count() > 1)
                                    <form method="POST" action="{{ route('landlord.listings.photos.update', [$listing, $photo]) }}" class="flex flex-wrap items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="move" value="earlier" @disabled($loop->first) aria-label="{{ __('Move photo :number earlier', ['number' => $loop->iteration]) }}" class="grid h-10 w-10 place-items-center rounded-xl text-brand hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold disabled:opacity-30"><x-icon name="arrow-left" /></button>
                                        <button type="submit" name="move" value="later" @disabled($loop->iteration === $images->count()) aria-label="{{ __('Move photo :number later', ['number' => $loop->iteration]) }}" class="grid h-10 w-10 place-items-center rounded-xl text-brand hover:bg-cream focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold disabled:opacity-30"><x-icon name="arrow-right" /></button>
                                        @unless ($photo->is_cover)
                                            <button type="submit" name="move" value="cover" class="link py-2 text-xs">{{ __('Make cover') }}</button>
                                        @endunless
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 rounded-2xl bg-cream p-4 text-sm text-muted">{{ __('No photos yet. Add them using the upload field above.') }}</p>
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-brand">{{ __('Rooms and availability') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('Manage rent, capacity, house policy, and availability per room.') }}</p>
                </div>
                <a href="{{ route('landlord.listings.rooms.create', $listing) }}" class="btn btn-secondary btn-small">{{ __('Add a room') }}</a>
            </div>

            @forelse ($listing->rooms as $room)
                <article class="mt-4 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-cream p-4">
                    <div>
                        <h3 class="font-semibold text-brand">{{ $room->name }}</h3>
                        <p class="mt-1 text-sm text-muted">₱{{ number_format($room->monthly_rent) }} / {{ __('month') }} · {{ __(ucfirst($room->room_type)) }} · <x-room-availability :room="$room" /></p>
                    </div>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('landlord.listings.rooms.edit', [$listing, $room]) }}" class="link">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('landlord.listings.rooms.destroy', [$listing, $room]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-semibold text-danger underline underline-offset-2">{{ __('Remove') }}</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="mt-4 rounded-2xl bg-cream p-4 text-sm text-muted">{{ __('Add at least one room so tenants can understand your rental options.') }}</p>
            @endforelse
        </section>
    </div>
</x-app-layout>

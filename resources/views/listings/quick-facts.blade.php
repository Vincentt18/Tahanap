@php
    $availableRooms = $listing->rooms->filter(fn ($room) => $room->isAvailable());
    $factRooms = $availableRooms->isNotEmpty() ? $availableRooms : $listing->rooms;
    $curfews = $factRooms->map(fn ($room) => $room->curfew ? \Illuminate\Support\Carbon::parse($room->curfew)->format('g:i A') : null)->unique();
    $policies = $factRooms->pluck('gender_policy')->unique();
    $facts = [];
    if ($factRooms->isNotEmpty()) {
        $facts[] = ['door', $availableRooms->isNotEmpty() ? trans_choice(':count room available|:count rooms available', $availableRooms->count()) : __('No rooms available')];
        if ($listing->freeBedCount() > 0) {
            $facts[] = ['bed', trans_choice(':count bed left|:count beds left', $listing->freeBedCount())];
        }
        if ($nextOpening = $listing->nextOpening()) {
            $facts[] = ['calendar', __('Available from :date', ['date' => $nextOpening->format('M j, Y')])];
        }
        $facts[] = ['users', $policies->count() > 1 ? __('Who can stay varies by room') : match ($policies->first()) {
            'women_only' => __('Women only'),
            'men_only' => __('Men only'),
            default => __('Any gender'),
        }];
        $facts[] = ['clock', $curfews->count() > 1 ? __('Curfew varies by room') : ($curfews->first() ? __('Curfew :time', ['time' => $curfews->first()]) : __('No curfew'))];
    }
    foreach (['wi-fi' => 'wifi', 'water' => 'water'] as $slug => $icon) {
        if ($amenity = $listing->amenities->firstWhere('slug', $slug)) {
            $facts[] = [$icon, __($amenity->name)];
        }
    }
@endphp
@if ($facts !== [])
    <ul class="mt-5 flex flex-wrap gap-x-6 gap-y-3 rounded-2xl border border-[#e7e2d7] bg-white px-5 py-4" aria-label="{{ __('Quick facts') }}">
        @foreach ($facts as [$icon, $fact])
            <li class="flex items-center gap-2 text-sm font-semibold text-[#123f42]"><x-icon :name="$icon" class="text-[#b66b1e]" />{{ $fact }}</li>
        @endforeach
    </ul>
@endif

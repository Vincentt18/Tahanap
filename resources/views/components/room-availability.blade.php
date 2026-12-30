@props(['room'])
<span {{ $attributes }}>
    @if ($room->opensOn())
        {{ __('Available from :date', ['date' => $room->opensOn()->format('M j, Y')]) }}
    @elseif ($room->isAvailable())
        {{ __('Available now') }}@if ($room->freeBeds() !== null) · {{ trans_choice(':free of :count bed left|:free of :count beds left', $room->capacity, ['free' => $room->freeBeds()]) }}@endif
    @elseif ($room->is_available)
        {{ __('Full right now') }}
    @else
        {{ __('Currently unavailable') }}
    @endif
</span>

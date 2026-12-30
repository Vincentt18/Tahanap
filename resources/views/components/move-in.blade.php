@props(['listing', 'tenant', 'moveIn' => null, 'formKey'])
@php($hasErrors = old('form_key') === $formKey && $errors->hasAny(['tenant_id', 'room_id', 'moved_in_on']))
@if ($moveIn)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-between gap-3 text-sm']) }}>
        <p class="font-semibold text-good">{{ $moveIn->room ? __('Moved in to :room on :date', ['room' => $moveIn->room->name, 'date' => $moveIn->moved_in_on->format('M j, Y')]) : __('Moved in on :date', ['date' => $moveIn->moved_in_on->format('M j, Y')]) }}</p>
        <form method="POST" action="{{ route('landlord.listings.move-ins.destroy', [$listing, $moveIn]) }}" data-confirm="{{ __('Remove this move-in? Use this only to fix a mistake. If the tenant moved out, update the room instead.') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="link">{{ __('Undo') }}</button>
        </form>
    </div>
@elseif ($listing->rooms->isNotEmpty())
    <details {{ $attributes }} @if ($hasErrors) open @endif>
        <summary class="w-fit cursor-pointer text-sm font-semibold text-brand">{{ __('Mark as moved in') }}</summary>
        <form method="POST" action="{{ route('landlord.listings.move-ins.store', $listing) }}" class="mt-3 space-y-3">
            @csrf
            <input type="hidden" name="form_key" value="{{ $formKey }}">
            <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-0">
                    <label for="{{ $formKey }}-room" class="block text-xs font-semibold text-muted">{{ __('Room') }}</label>
                    <select id="{{ $formKey }}-room" name="room_id" required class="mt-1 block max-w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                        @foreach ($listing->rooms as $room)
                            <option value="{{ $room->id }}" @selected($hasErrors && (int) old('room_id') === $room->id)>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="{{ $formKey }}-date" class="block text-xs font-semibold text-muted">{{ __('Move-in date') }}</label>
                    <input id="{{ $formKey }}-date" name="moved_in_on" type="date" required max="{{ today()->toDateString() }}" value="{{ $hasErrors ? old('moved_in_on') : today()->toDateString() }}" class="mt-1 block rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                </div>
                <button type="submit" class="btn btn-main">{{ __('Save') }}</button>
            </div>
            <input type="hidden" name="updates_room" value="0">
            <label class="flex items-start gap-2 text-sm text-body">
                <input type="checkbox" name="updates_room" value="1" @checked(! $hasErrors || old('updates_room')) class="mt-0.5 rounded border-field text-brand focus:ring-gold">
                {{ __('Also update the room: one less free bed, or no longer available if it is rented as a whole') }}
            </label>
            @if ($hasErrors)
                <x-input-error :messages="[...$errors->get('tenant_id'), ...$errors->get('room_id'), ...$errors->get('moved_in_on')]" />
            @endif
        </form>
    </details>
@endif

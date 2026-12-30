@props(['slots' => null, 'value' => null])
@php($selectedTime = old('requested_at', $value))
<div {{ $attributes }}>
    <label for="requested-at" class="block text-sm font-semibold text-brand">{{ $slots === null ? __('Preferred date and time') : __('Open visit times') }}</label>
    @if ($slots === null)
        <input id="requested-at" name="requested_at" type="datetime-local" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ $selectedTime }}" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
    @elseif ($slots->isEmpty())
        <p class="mt-2 rounded-xl bg-cream p-3 text-sm text-muted">{{ __('No visit times are open in the next two weeks. Send the landlord a message instead.') }}</p>
    @else
        <select id="requested-at" name="requested_at" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            <option value="">{{ __('Choose a time') }}</option>
            @foreach ($slots as $times)
                <optgroup label="{{ $times[0]->translatedFormat('l, M j') }}">
                    @foreach ($times as $time)
                        <option value="{{ $time->format('Y-m-d\TH:i') }}" @selected($selectedTime === $time->format('Y-m-d\TH:i'))>{{ $time->translatedFormat('D, M j') }} · {{ $time->format('g:i A') }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-muted">{{ __('Each visit is up to one hour. Times are in Philippine time.') }}</p>
    @endif
    <x-input-error :messages="$errors->get('requested_at')" class="mt-1" />
</div>

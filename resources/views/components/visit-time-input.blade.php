@props(['slots' => null, 'value' => null])
@php($selectedTime = old('requested_at', $value))
<div {{ $attributes }}>
    <label for="requested-at" class="block text-sm font-semibold text-[#123f42]">{{ $slots === null ? __('Preferred date and time') : __('Open visit times') }}</label>
    @if ($slots === null)
        <input id="requested-at" name="requested_at" type="datetime-local" min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ $selectedTime }}" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
    @elseif ($slots->isEmpty())
        <p class="mt-2 rounded-xl bg-[#f7f5ef] p-3 text-sm text-[#52676a]">{{ __('No visit times are open in the next two weeks. Send the landlord a message instead.') }}</p>
    @else
        <select id="requested-at" name="requested_at" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            <option value="">{{ __('Choose a time') }}</option>
            @foreach ($slots as $times)
                <optgroup label="{{ $times[0]->translatedFormat('l, M j') }}">
                    @foreach ($times as $time)
                        <option value="{{ $time->format('Y-m-d\TH:i') }}" @selected($selectedTime === $time->format('Y-m-d\TH:i'))>{{ $time->translatedFormat('D, M j') }} · {{ $time->format('g:i A') }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-[#52676a]">{{ __('Each visit is up to one hour. Times are in Philippine time.') }}</p>
    @endif
    <x-input-error :messages="$errors->get('requested_at')" class="mt-1" />
</div>

<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">{{ $listing->title }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Visiting hours') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <form method="POST" action="{{ route('landlord.listings.visiting-hours.update', $listing) }}" class="rounded-3xl border border-[#e7e2d7] bg-white p-5 shadow-sm sm:p-8">
            @csrf
            @method('PUT')
            <p class="text-sm leading-6 text-[#52676a]">{{ __('Choose the days and times you can show this place. Tenants pick a one-hour time in the next two weeks, and a time disappears once it is requested. If no day is selected, tenants can suggest any time.') }}</p>

            <div class="mt-5 divide-y divide-[#eeeae2]">
                @foreach (\App\Models\VisitingHour::WEEKDAYS as $weekday => $dayName)
                    @php
                        $savedHours = $visitingHours->get($weekday);
                        $isOpen = $errors->any() ? (bool) old("hours.{$weekday}.is_open") : $savedHours !== null;
                        $startsAt = old("hours.{$weekday}.starts_at", substr($savedHours->starts_at ?? '09:00', 0, 5));
                        $endsAt = old("hours.{$weekday}.ends_at", substr($savedHours->ends_at ?? '17:00', 0, 5));
                    @endphp
                    <fieldset class="grid gap-3 py-4 sm:grid-cols-[1fr_auto] sm:items-center">
                        <legend class="sr-only">{{ __($dayName) }}</legend>
                        <label class="flex items-center gap-3 font-semibold text-[#123f42]">
                            <input type="checkbox" name="hours[{{ $weekday }}][is_open]" value="1" @checked($isOpen) class="rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                            {{ __($dayName) }}
                        </label>
                        <div class="flex items-center gap-2 text-sm text-[#52676a]">
                            <input type="time" name="hours[{{ $weekday }}][starts_at]" value="{{ $startsAt }}" aria-label="{{ __('Opening time') }}" class="w-full min-w-0 rounded-xl border-[#d6d2c8] px-2 text-sm focus:border-[#123f42] focus:ring-[#123f42] sm:w-36">
                            <span>{{ __('to') }}</span>
                            <input type="time" name="hours[{{ $weekday }}][ends_at]" value="{{ $endsAt }}" aria-label="{{ __('Closing time') }}" class="w-full min-w-0 rounded-xl border-[#d6d2c8] px-2 text-sm focus:border-[#123f42] focus:ring-[#123f42] sm:w-36">
                        </div>
                        <x-input-error :messages="[...$errors->get('hours.'.$weekday.'.starts_at'), ...$errors->get('hours.'.$weekday.'.ends_at')]" class="sm:col-span-2" />
                    </fieldset>
                @endforeach
            </div>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Save visiting hours') }}</button>
                <a href="{{ route('landlord.listings.index') }}" class="rounded-xl border border-[#d6d2c8] px-4 py-2 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Back to your listings') }}</a>
            </div>
        </form>
    </div>
</x-app-layout>

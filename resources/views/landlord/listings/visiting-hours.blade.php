<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ $listing->title }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Visiting hours') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <x-flash-status class="mb-6" />

        <form method="POST" action="{{ route('landlord.listings.visiting-hours.update', $listing) }}" class="rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-8">
            @csrf
            @method('PUT')
            <p class="text-sm leading-6 text-muted">{{ __('Choose the days and times you can show this place. Tenants pick a one-hour time in the next two weeks, and a time disappears once it is requested. If no day is selected, tenants can suggest any time.') }}</p>

            <div class="mt-5 divide-y divide-line-soft">
                @foreach (\App\Models\VisitingHour::WEEKDAYS as $weekday => $dayName)
                    @php
                        $savedHours = $visitingHours->get($weekday);
                        $isOpen = $errors->any() ? (bool) old("hours.{$weekday}.is_open") : $savedHours !== null;
                        $startsAt = old("hours.{$weekday}.starts_at", substr($savedHours->starts_at ?? '09:00', 0, 5));
                        $endsAt = old("hours.{$weekday}.ends_at", substr($savedHours->ends_at ?? '17:00', 0, 5));
                    @endphp
                    <fieldset class="grid gap-3 py-4 sm:grid-cols-[1fr_auto] sm:items-center">
                        <legend class="sr-only">{{ __($dayName) }}</legend>
                        <label class="flex items-center gap-3 font-semibold text-brand">
                            <input type="checkbox" name="hours[{{ $weekday }}][is_open]" value="1" @checked($isOpen) class="rounded border-field text-brand focus:ring-gold">
                            {{ __($dayName) }}
                        </label>
                        <div class="flex items-center gap-2 text-sm text-muted">
                            <input type="time" name="hours[{{ $weekday }}][starts_at]" value="{{ $startsAt }}" aria-label="{{ __('Opening time') }}" class="w-full min-w-0 rounded-xl border-field px-2 text-sm focus:border-brand focus:ring-brand sm:w-36">
                            <span>{{ __('to') }}</span>
                            <input type="time" name="hours[{{ $weekday }}][ends_at]" value="{{ $endsAt }}" aria-label="{{ __('Closing time') }}" class="w-full min-w-0 rounded-xl border-field px-2 text-sm focus:border-brand focus:ring-brand sm:w-36">
                        </div>
                        <x-input-error :messages="[...$errors->get('hours.'.$weekday.'.starts_at'), ...$errors->get('hours.'.$weekday.'.ends_at')]" class="sm:col-span-2" />
                    </fieldset>
                @endforeach
            </div>
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <button type="submit" class="btn btn-main">{{ __('Save visiting hours') }}</button>
                <a href="{{ route('landlord.listings.index') }}" class="btn btn-secondary btn-small">{{ __('Back to your listings') }}</a>
            </div>
        </form>
    </div>
</x-app-layout>

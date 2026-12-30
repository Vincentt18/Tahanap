<x-app-layout>
    <x-slot name="title">{{ __('Suggest a place') }}</x-slot>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Search near a place') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ __('Suggest a school or workplace') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ route('place-suggestions.store') }}" class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-sm sm:p-8">
            @csrf
            <p class="!mt-0 text-sm leading-6 text-muted">{{ __('Is your school or workplace missing from the search? Tell us, and an admin will check it before it appears.') }}</p>
            <div>
                <x-input-label for="place_name" :value="__('Place name')" />
                <x-text-input id="place_name" name="place_name" type="text" class="mt-1 block w-full" :value="old('place_name')" minlength="3" maxlength="255" required />
                <x-input-error :messages="$errors->get('place_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="place_type" :value="__('Place type')" />
                <select id="place_type" name="place_type" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                    <option value="college" @selected(old('place_type') === 'college')>{{ __('College or university') }}</option>
                    <option value="factory" @selected(old('place_type') === 'factory')>{{ __('Factory or workplace') }}</option>
                </select>
                <x-input-error :messages="$errors->get('place_type')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="place_address" :value="__('Street and city')" />
                <x-text-input id="place_address" name="place_address" type="text" class="mt-1 block w-full" :value="old('place_address')" minlength="5" maxlength="255" required />
                <x-input-error :messages="$errors->get('place_address')" class="mt-2" />
            </div>
            <div class="flex flex-wrap gap-3 border-t border-line-soft pt-5">
                <button type="submit" class="btn btn-main">{{ __('Send suggestion') }}</button>
                <a href="{{ route('listings.search') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-app-layout>

@php
    $stepNames = [__('Details'), __('Location'), __('Amenities'), __('Photos'), __('Review')];
@endphp
<nav x-cloak x-show="isReady" aria-label="{{ __('Listing steps') }}">
    <ol class="grid grid-cols-5 gap-1 sm:gap-2">
        @foreach ($stepNames as $stepIndex => $stepName)
            <li class="min-w-0">
                <button type="button" x-on:click="goTo({{ $stepIndex }})" x-bind:aria-current="step === {{ $stepIndex }} ? 'step' : null" class="group w-full rounded-lg py-2 text-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                    <span class="block h-1.5 rounded-full" x-bind:class="step >= {{ $stepIndex }} ? 'bg-[#123f42]' : 'bg-[#e7e2d7]'"></span>
                    <span class="mt-2 block truncate text-sm font-semibold text-[#66797b] group-aria-[current=step]:text-[#123f42] max-sm:sr-only">{{ $stepIndex + 1 }}. {{ $stepName }}</span>
                </button>
            </li>
        @endforeach
    </ol>
    <p class="mt-2 text-sm font-semibold text-[#123f42] sm:sr-only" aria-live="polite" x-text="stepLabels[step]"></p>
</nav>

<section x-ref="step0" x-show="step === 0" data-form-step class="space-y-6">
    <div>
        <x-input-label for="title" :value="__('Listing name')" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $listing?->title)" maxlength="120" required />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" :value="__('About the place')" />
        <textarea id="description" name="description" rows="5" required maxlength="5000" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-[#17383a] shadow-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('description', $listing?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>
</section>

<section x-ref="step1" x-show="step === 1" data-form-step class="space-y-6">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="neighborhood" :value="__('Neighborhood')" />
            <x-text-input id="neighborhood" name="neighborhood" type="text" class="mt-1 block w-full" :value="old('neighborhood', $listing?->neighborhood)" maxlength="100" required />
            <x-input-error :messages="$errors->get('neighborhood')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="address" :value="__('Street address')" />
            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $listing?->address)" maxlength="255" required />
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>
    </div>

    <fieldset class="rounded-2xl border border-[#e7e2d7] p-4">
        <legend class="px-2 text-sm font-semibold text-[#123f42]">{{ __('Map pin') }}</legend>
        <p class="text-sm text-[#52676a]">{{ __('Tap the map or drag the pin to mark where your place is.') }}</p>
        <div
            data-map-picker
            data-latitude-input="latitude"
            data-longitude-input="longitude"
            role="region"
            aria-label="{{ __('Interactive listing location pin picker') }}"
            class="relative mt-4 h-72 overflow-hidden rounded-2xl border border-[#e7e2d7] bg-[#eaf2ef]"
        >
            <p data-map-status role="status" class="absolute left-3 right-3 top-3 z-[1000] rounded-xl bg-white px-3 py-2 text-xs text-[#52676a] shadow">{{ __('Loading OpenStreetMap tiles…') }}</p>
        </div>
        <p class="mt-2 text-xs text-[#52676a]">{{ __('Map tiles © OpenStreetMap contributors.') }}</p>
        <p data-pin-error role="alert" class="mt-2 text-sm font-semibold text-[#8b3c2c]"></p>
        <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
        <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
        <details data-coordinates class="mt-3">
            <summary class="cursor-pointer text-sm font-semibold text-[#52676a]">{{ __('Type the coordinates instead') }}</summary>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <x-input-label for="latitude" :value="__('Latitude')" />
                    <x-text-input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" class="mt-1 block w-full" :value="old('latitude', $listing?->latitude)" required />
                </div>
                <div>
                    <x-input-label for="longitude" :value="__('Longitude')" />
                    <x-text-input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" class="mt-1 block w-full" :value="old('longitude', $listing?->longitude)" required />
                </div>
            </div>
        </details>
    </fieldset>
</section>

<section x-ref="step2" x-show="step === 2" data-form-step class="space-y-6">
    @php
        $selectedAmenityIds = session()->hasOldInput()
            ? array_map('intval', (array) old('amenities', []))
            : ($listing?->amenities->modelKeys() ?? []);
    @endphp
    <fieldset class="rounded-2xl border border-[#e7e2d7] p-4">
        <legend class="px-2 text-sm font-semibold text-[#123f42]">{{ __('Utilities and amenities') }}</legend>
        <p class="mb-4 text-sm text-[#52676a]">{{ __('Select everything available to tenants. Search filters use these choices.') }}</p>
        <div class="grid gap-3 sm:grid-cols-3">
            @forelse ($amenities as $amenity)
                <label for="amenity-{{ $amenity->id }}" class="flex items-center gap-3 text-sm text-[#40575a]">
                    <input id="amenity-{{ $amenity->id }}" type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked(in_array($amenity->id, $selectedAmenityIds, true)) class="rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                    {{ __($amenity->name) }}
                </label>
            @empty
                <p class="text-sm text-[#52676a] sm:col-span-3">{{ __('No utilities or amenities have been set up yet.') }}</p>
            @endforelse
        </div>
        <x-input-error :messages="$errors->get('amenities')" class="mt-2" />
        <x-input-error :messages="$errors->get('amenities.*')" class="mt-2" />
    </fieldset>
</section>

<section x-ref="step3" x-show="step === 3" data-form-step class="space-y-6">
    <div>
        <x-input-label for="photos" :value="__('Photos (optional)')" />
        <input id="photos" data-upload-input data-max-total-megabytes="{{ \App\Models\Listing::MAX_UPLOAD_MEGABYTES }}" aria-describedby="photos-help upload-size-error" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple class="mt-1 block w-full rounded-xl border border-[#d6d2c8] bg-white p-3 text-sm text-[#52676a] file:me-4 file:rounded-lg file:border-0 file:bg-[#eaf2ef] file:px-4 file:py-2 file:font-semibold file:text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
        <ul data-photo-previews class="mt-3 grid grid-cols-2 gap-3 empty:hidden sm:grid-cols-4" aria-label="{{ __('Photos to upload') }}"></ul>
        <template data-photo-preview-template>
            <li class="relative overflow-hidden rounded-2xl border border-[#e7e2d7]">
                <img alt="" class="aspect-[4/3] w-full bg-[#eaf2ef] object-cover">
                <p class="truncate px-3 py-2 text-xs text-[#52676a]"></p>
                <button type="button" data-label="{{ __('Remove :name') }}" class="absolute right-2 top-2 grid h-10 w-10 place-items-center rounded-full bg-white/95 text-[#8b3c2c] shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]"><x-icon name="close" /></button>
            </li>
        </template>
        <p id="photos-help" class="mt-2 text-xs text-[#52676a]">{{ __('Add up to 8 images per save and :count per listing. JPG, PNG, and WebP files up to 5 MB each, and :max MB in total including the 360° image.', ['count' => \App\Models\Listing::MAX_PHOTOS, 'max' => \App\Models\Listing::MAX_UPLOAD_MEGABYTES]) }}</p>
        <p id="upload-size-error" data-upload-size-error role="alert" class="mt-2 text-sm text-[#8b3c2c]"></p>
        <x-input-error :messages="$errors->get('photos')" class="mt-2" />
        <x-input-error :messages="$errors->get('photos.*')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="tour_image" :value="__('Optional 360° room tour image')" />
        <input id="tour_image" data-upload-input name="tour_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="mt-1 block w-full rounded-xl border border-[#d6d2c8] bg-white p-3 text-sm text-[#52676a] file:me-4 file:rounded-lg file:border-0 file:bg-[#eaf2ef] file:px-4 file:py-2 file:font-semibold file:text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
        <p class="mt-2 text-xs leading-5 text-[#52676a]">{{ __('Upload an equirectangular 2:1 panorama image (JPG, PNG, or WebP, up to 20 MB). Leave empty to keep the current tour.') }}</p>
        <x-input-error :messages="$errors->get('tour_image')" class="mt-2" />
    </div>
</section>

<section x-cloak x-show="isReady && step === 4" class="space-y-4">
    <h2 class="text-xl font-bold text-[#123f42]">{{ __('Check your listing') }}</h2>
    <p class="text-sm text-[#52676a]">{{ __('Make sure everything is right before you save.') }}</p>
    <dl class="divide-y divide-[#eeeae2] rounded-2xl border border-[#e7e2d7]">
        @foreach ([
            ['title', 0, __('Listing name')],
            ['description', 0, __('About the place')],
            ['address', 1, __('Address')],
            ['pin', 1, __('Map pin')],
            ['amenities', 2, __('Utilities and amenities')],
            ['photos', 3, __('New photos')],
        ] as [$key, $stepIndex, $label])
            <div class="flex items-start justify-between gap-4 p-4">
                <div class="min-w-0">
                    <dt class="text-sm font-semibold text-[#52676a]">{{ $label }}</dt>
                    <dd class="mt-1 whitespace-pre-line break-words text-[#123f42]" x-text="review.{{ $key }}"></dd>
                </div>
                <button type="button" x-on:click="goTo({{ $stepIndex }})" aria-label="{{ __('Change: :field', ['field' => $label]) }}" class="shrink-0 text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Change') }}</button>
            </div>
        @endforeach
    </dl>
</section>

<div x-cloak x-show="isReady" class="flex justify-between gap-3">
    <button type="button" x-show="step > 0" x-on:click="goTo(step - 1)" class="rounded-xl border border-[#d6d2c8] px-5 py-3 text-sm font-semibold text-[#123f42] hover:border-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Back') }}</button>
    <button type="button" x-show="step < 4" x-on:click="goTo(step + 1)" class="ms-auto rounded-xl bg-[#123f42] px-6 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Next') }}</button>
</div>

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
    <legend class="px-2 text-sm font-semibold text-[#123f42]">{{ __('Map coordinates') }}</legend>
    <p class="mb-4 text-sm text-[#52676a]">{{ __('Click the map or drag the pin to set the coordinates. You can also enter them below.') }}</p>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="latitude" :value="__('Latitude')" />
            <x-text-input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" class="mt-1 block w-full" :value="old('latitude', $listing?->latitude)" required />
            <x-input-error :messages="$errors->get('latitude')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="longitude" :value="__('Longitude')" />
            <x-text-input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" class="mt-1 block w-full" :value="old('longitude', $listing?->longitude)" required />
            <x-input-error :messages="$errors->get('longitude')" class="mt-2" />
        </div>
    </div>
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
</fieldset>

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

<div>
    <x-input-label for="photos" :value="__('Photos (optional)')" />
    <input id="photos" data-upload-input data-max-total-megabytes="{{ \App\Models\Listing::MAX_UPLOAD_MEGABYTES }}" aria-describedby="photos-help upload-size-error" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple class="mt-1 block w-full rounded-xl border border-[#d6d2c8] bg-white p-3 text-sm text-[#52676a] file:me-4 file:rounded-lg file:border-0 file:bg-[#eaf2ef] file:px-4 file:py-2 file:font-semibold file:text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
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

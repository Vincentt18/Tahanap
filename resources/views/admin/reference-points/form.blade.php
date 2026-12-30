<x-app-layout>
    <x-slot name="header">
        <p class="eyebrow">{{ __('Admin workspace') }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-brand">{{ $isEditing ? __('Edit reference point') : __('Add a reference point') }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ $isEditing ? route('admin.reference-points.update', $referencePoint) : route('admin.reference-points.store') }}" class="space-y-5 rounded-2xl border border-line bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @elseif ($suggestion)
                <input type="hidden" name="suggestion_id" value="{{ $suggestion->id }}">
                <p class="!mt-0 rounded-2xl bg-brand-soft p-4 text-sm text-brand">{{ __('This place was suggested by a user. Check the details and place the pin before you add it.') }}</p>
            @endif

            <div>
                <label for="name" class="block text-sm font-semibold text-brand">{{ __('Place name') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name', $referencePoint->name) }}" maxlength="255" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                @error('name')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="slug" class="block text-sm font-semibold text-brand">{{ __('URL slug') }}</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $referencePoint->slug) }}" maxlength="255" pattern="[A-Za-z0-9_-]+" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                @error('slug')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="type" class="block text-sm font-semibold text-brand">{{ __('Place type') }}</label>
                <select id="type" name="type" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                    <option value="college" @selected(old('type', $referencePoint->type) === 'college')>{{ __('College or university') }}</option>
                    <option value="factory" @selected(old('type', $referencePoint->type) === 'factory')>{{ __('Factory or workplace') }}</option>
                </select>
                @error('type')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="address" class="block text-sm font-semibold text-brand">{{ __('Address (optional)') }}</label>
                <input id="address" name="address" type="text" value="{{ old('address', $referencePoint->address) }}" maxlength="255" class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                @error('address')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
            </div>

            <div>
                <p class="text-sm font-semibold text-brand">{{ __('Map pin') }}</p>
                <p class="text-sm text-muted">{{ __('Tap the map or drag the pin to mark where the place is.') }}</p>
                <div data-map-picker data-latitude-input="latitude" data-longitude-input="longitude" role="region" aria-label="{{ __('Map to place the pin') }}" class="relative z-0 mt-2 h-72 overflow-hidden rounded-2xl border border-line bg-brand-soft">
                    <p data-map-status role="status" class="absolute left-3 right-3 top-3 z-[1000] rounded-xl bg-white px-3 py-2 text-xs text-muted shadow">{{ __('Loading OpenStreetMap tiles…') }}</p>
                </div>
                <p class="mt-2 text-xs text-muted">{{ __('Map tiles © OpenStreetMap contributors.') }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="latitude" class="block text-sm font-semibold text-brand">{{ __('Latitude') }}</label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $referencePoint->latitude) }}" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                    @error('latitude')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="longitude" class="block text-sm font-semibold text-brand">{{ __('Longitude') }}</label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $referencePoint->longitude) }}" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                    @error('longitude')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm font-medium text-body">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $referencePoint->exists ? $referencePoint->is_active : true)) class="rounded border-field text-brand focus:ring-gold">
                    {{ __('Active and available in search filters') }}
                </label>
                @error('is_active')<p class="mt-1 text-sm text-danger">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-wrap gap-3 border-t border-line-soft pt-5">
                <button type="submit" class="btn btn-main">{{ $isEditing ? __('Save changes') : __('Create reference point') }}</button>
                <a href="{{ route('admin.reference-points.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <p class="text-sm font-semibold uppercase tracking-[0.15em] text-[#b66b1e]">Admin workspace</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123f42]">{{ $isEditing ? 'Edit reference point' : 'Add a reference point' }}</h1>
    </x-slot>

    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="POST" action="{{ $isEditing ? route('admin.reference-points.update', $referencePoint) : route('admin.reference-points.store') }}" class="space-y-5 rounded-3xl border border-[#e7e2d7] bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @if ($isEditing)
                @method('PUT')
            @endif

            <div>
                <label for="name" class="block text-sm font-semibold text-[#123f42]">Place name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $referencePoint->name) }}" maxlength="255" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] focus:border-[#123f42] focus:ring-[#123f42]">
                @error('name')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="slug" class="block text-sm font-semibold text-[#123f42]">URL slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $referencePoint->slug) }}" maxlength="255" pattern="[A-Za-z0-9_-]+" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] focus:border-[#123f42] focus:ring-[#123f42]">
                @error('slug')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="type" class="block text-sm font-semibold text-[#123f42]">Place type</label>
                <select id="type" name="type" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="college" @selected(old('type', $referencePoint->type) === 'college')>College or university</option>
                    <option value="factory" @selected(old('type', $referencePoint->type) === 'factory')>Factory or workplace</option>
                </select>
                @error('type')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="address" class="block text-sm font-semibold text-[#123f42]">Address (optional)</label>
                <input id="address" name="address" type="text" value="{{ old('address', $referencePoint->address) }}" maxlength="255" class="mt-1 block w-full rounded-xl border-[#d6d2c8] focus:border-[#123f42] focus:ring-[#123f42]">
                @error('address')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="latitude" class="block text-sm font-semibold text-[#123f42]">Latitude</label>
                    <input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude', $referencePoint->latitude) }}" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] focus:border-[#123f42] focus:ring-[#123f42]">
                    @error('latitude')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="longitude" class="block text-sm font-semibold text-[#123f42]">Longitude</label>
                    <input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude', $referencePoint->longitude) }}" required class="mt-1 block w-full rounded-xl border-[#d6d2c8] focus:border-[#123f42] focus:ring-[#123f42]">
                    @error('longitude')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm font-medium text-[#40575a]">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $referencePoint->exists ? $referencePoint->is_active : true)) class="rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                    Active and available in search filters
                </label>
                @error('is_active')<p class="mt-1 text-sm text-[#8b3c2c]">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-wrap gap-3 border-t border-[#eeeae2] pt-5">
                <button type="submit" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ $isEditing ? 'Save changes' : 'Create reference point' }}</button>
                <a href="{{ route('admin.reference-points.index') }}" class="rounded-xl border border-[#d6d2c8] px-5 py-3 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>

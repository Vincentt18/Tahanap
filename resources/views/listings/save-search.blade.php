<details class="mt-4 rounded-2xl border border-[#e7e2d7] bg-white p-4" @if ($errors->has('name')) open @endif>
    <summary class="cursor-pointer text-sm font-semibold text-[#123f42]">{{ __('Save this search') }}</summary>
    <p class="mt-2 text-sm text-[#52676a]">{{ __('We will email you when a new place matches these filters.') }}</p>
    <form method="POST" action="{{ route('tenant.saved-searches.store') }}" class="mt-3 flex flex-wrap items-end gap-3">
        @csrf
        @foreach (\Illuminate\Support\Arr::except($filters, ['sort']) as $key => $value)
            @foreach (\Illuminate\Support\Arr::wrap($value) as $item)
                <input type="hidden" name="{{ $key }}{{ is_array($value) ? '[]' : '' }}" value="{{ $item }}">
            @endforeach
        @endforeach
        <div class="min-w-0 flex-1">
            <label for="search-name" class="block text-sm font-semibold text-[#123f42]">{{ __('Name') }}</label>
            <input id="search-name" name="name" type="text" maxlength="60" required value="{{ old('name') }}" placeholder="{{ __('Rooms near campus') }}" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
        </div>
        <button type="submit" class="rounded-xl bg-[#123f42] px-4 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Save search') }}</button>
    </form>
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</details>

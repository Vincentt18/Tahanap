<details class="mt-4 rounded-2xl border border-line bg-white p-4" @if ($errors->has('name')) open @endif>
    <summary class="cursor-pointer text-sm font-semibold text-brand">{{ __('Save this search') }}</summary>
    <p class="mt-2 text-sm text-muted">{{ __('We will email you when a new place matches these filters.') }}</p>
    <form method="POST" action="{{ route('tenant.saved-searches.store') }}" class="mt-3 flex flex-wrap items-end gap-3">
        @csrf
        @foreach (\Illuminate\Support\Arr::except($filters, ['sort']) as $key => $value)
            @foreach (\Illuminate\Support\Arr::wrap($value) as $item)
                <input type="hidden" name="{{ $key }}{{ is_array($value) ? '[]' : '' }}" value="{{ $item }}">
            @endforeach
        @endforeach
        <div class="min-w-0 flex-1">
            <label for="search-name" class="block text-sm font-semibold text-brand">{{ __('Name') }}</label>
            <input id="search-name" name="name" type="text" maxlength="60" required value="{{ old('name') }}" placeholder="{{ __('Rooms near campus') }}" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
        </div>
        <button type="submit" class="btn btn-main">{{ __('Save search') }}</button>
    </form>
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</details>

<form method="GET" action="{{ route('listings.search') }}" class="mt-5 space-y-5">
    <div>
        <label for="{{ $idPrefix }}q" class="block text-sm font-semibold text-[#123f42]">{{ $canSeeExactLocation ? __('Street, neighborhood, or name') : __('Neighborhood or name') }}</label>
        <input id="{{ $idPrefix }}q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
        @unless ($canSeeExactLocation)
            <p class="mt-1 text-xs leading-5 text-[#52676a]">{{ auth()->check() ? __('Verify your email to search by street.') : __('Sign in to search by street.') }}</p>
        @endunless
    </div>

    <div>
        <label for="{{ $idPrefix }}reference_point_id" class="block text-sm font-semibold text-[#123f42]">{{ __('Reference place') }}</label>
        <select id="{{ $idPrefix }}reference_point_id" name="reference_point_id" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            <option value="">{{ __('Choose a school or work area') }}</option>
            @foreach ($referencePoints as $point)
                <option value="{{ $point->id }}" @selected((string) ($filters['reference_point_id'] ?? '') === (string) $point->id)>{{ $point->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('reference_point_id')" class="mt-1" />
    </div>

    <fieldset>
        <legend class="text-sm font-semibold text-[#123f42]">{{ __('Monthly rent (₱)') }}</legend>
        <div class="mt-2 grid grid-cols-2 gap-2">
            <div>
                <label for="{{ $idPrefix }}min_rent" class="sr-only">{{ __('Minimum monthly rent') }}</label>
                <input id="{{ $idPrefix }}min_rent" name="min_rent" type="number" min="500" max="200000" step="100" value="{{ $filters['min_rent'] ?? '' }}" placeholder="{{ __('Min') }}" class="block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            </div>
            <div>
                <label for="{{ $idPrefix }}max_rent" class="sr-only">{{ __('Maximum monthly rent') }}</label>
                <input id="{{ $idPrefix }}max_rent" name="max_rent" type="number" min="500" max="200000" step="100" value="{{ $filters['max_rent'] ?? '' }}" placeholder="{{ __('Max') }}" class="block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            </div>
        </div>
        <x-input-error :messages="$errors->get('min_rent')" class="mt-1" />
        <x-input-error :messages="$errors->get('max_rent')" class="mt-1" />
    </fieldset>

    <div>
        <label for="{{ $idPrefix }}room_type" class="block text-sm font-semibold text-[#123f42]">{{ __('Room type') }}</label>
        <select id="{{ $idPrefix }}room_type" name="room_type" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
            <option value="">{{ __('Any type') }}</option>
            @foreach (['private' => 'Private', 'shared' => 'Shared', 'studio' => 'Studio'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['room_type'] ?? '') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>

    @php($moreCount = collect($filters)->only(['walking_minutes', 'gender_policy', 'curfew'])->filter()->count() + count($filters['utilities'] ?? []) + (($filters['availability'] ?? 'available') === 'available' ? 0 : 1) + (($filters['sort'] ?? 'newest') === 'newest' ? 0 : 1))
    <details class="border-t border-[#eeeae2] pt-4" @if ($moreCount > 0 || $errors->hasAny(['walking_minutes', 'utilities', 'utilities.*', 'sort'])) open @endif>
        <summary class="cursor-pointer rounded-lg py-1 text-sm font-semibold text-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('More filters') }}@if ($moreCount > 0) ({{ $moreCount }})@endif</summary>
        <div class="mt-4 space-y-5">
            <div>
                <label for="{{ $idPrefix }}walking_minutes" class="block text-sm font-semibold text-[#123f42]">{{ __('Approx. walking time') }}</label>
                <select id="{{ $idPrefix }}walking_minutes" name="walking_minutes" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="">{{ __('Any distance') }}</option>
                    @foreach ([5 => 'Up to 5 minutes', 10 => 'Up to 10 minutes', 15 => 'Up to 15 minutes', 20 => '20 minutes or more'] as $value => $label)
                        <option value="{{ $value }}" @selected((string) ($filters['walking_minutes'] ?? '') === (string) $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('walking_minutes')" class="mt-1" />
            </div>

            <fieldset>
                <legend class="text-sm font-semibold text-[#123f42]">{{ __('Included utilities') }}</legend>
                <div class="mt-2 space-y-2">
                    @foreach (['water' => 'Water', 'electricity' => 'Electricity', 'wi-fi' => 'Wi-Fi'] as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-[#40575a]">
                            <input type="checkbox" name="utilities[]" value="{{ $value }}" @checked(in_array($value, $filters['utilities'] ?? [], true)) class="rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                            {{ __($label) }}
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('utilities')" class="mt-1" />
                <x-input-error :messages="$errors->get('utilities.*')" class="mt-1" />
            </fieldset>

            <div>
                <label for="{{ $idPrefix }}gender_policy" class="block text-sm font-semibold text-[#123f42]">{{ __('Gender policy') }}</label>
                <select id="{{ $idPrefix }}gender_policy" name="gender_policy" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="">{{ __('Any policy') }}</option>
                    @foreach (['any' => 'Any gender', 'women_only' => 'Women only', 'men_only' => 'Men only'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['gender_policy'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="{{ $idPrefix }}curfew" class="block text-sm font-semibold text-[#123f42]">{{ __('Curfew') }}</label>
                <select id="{{ $idPrefix }}curfew" name="curfew" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="">{{ __('Any curfew') }}</option>
                    <option value="none" @selected(($filters['curfew'] ?? '') === 'none')>{{ __('No curfew') }}</option>
                    @foreach (['20:00' => '8:00 PM or later', '21:00' => '9:00 PM or later', '22:00' => '10:00 PM or later', '23:00' => '11:00 PM or later'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['curfew'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="{{ $idPrefix }}availability" class="block text-sm font-semibold text-[#123f42]">{{ __('Availability') }}</label>
                <select id="{{ $idPrefix }}availability" name="availability" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="available" @selected(($filters['availability'] ?? 'available') === 'available')>{{ __('Available now') }}</option>
                    <option value="soon" @selected(($filters['availability'] ?? '') === 'soon')>{{ __('Opening soon') }}</option>
                    <option value="any" @selected(($filters['availability'] ?? '') === 'any')>{{ __('Any availability') }}</option>
                </select>
            </div>

            <div>
                <label for="{{ $idPrefix }}sort" class="block text-sm font-semibold text-[#123f42]">{{ __('Sort by') }}</label>
                <select id="{{ $idPrefix }}sort" name="sort" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                    <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('Newest') }}</option>
                    <option value="rent" @selected(($filters['sort'] ?? '') === 'rent')>{{ __('Lowest rent') }}</option>
                    <option value="distance" @selected(($filters['sort'] ?? '') === 'distance')>{{ __('Closest to reference') }}</option>
                </select>
                <x-input-error :messages="$errors->get('sort')" class="mt-1" />
            </div>
        </div>
    </details>

    <div class="flex items-center gap-3 border-t border-[#eeeae2] pt-4">
        <button type="submit" class="flex-1 rounded-xl bg-[#123f42] px-4 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Apply filters') }}</button>
        <a href="{{ route('listings.search') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Clear') }}</a>
    </div>
</form>

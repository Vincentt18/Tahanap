<form method="GET" action="{{ route('listings.search') }}" class="{{ $isBar ? 'grid items-start gap-3 lg:grid-cols-[1.4fr_1.4fr_1.2fr_1fr_auto]' : 'mt-5 space-y-5' }}">
    <div>
        <label for="{{ $idPrefix }}q" class="block text-sm font-semibold text-brand">{{ $canSeeExactLocation ? __('Street, neighborhood, or name') : __('Neighborhood or name') }}</label>
        <input id="{{ $idPrefix }}q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
        @unless ($canSeeExactLocation)
            <p class="mt-1 text-xs leading-5 text-muted">{{ auth()->check() ? __('Verify your email to search by street.') : __('Sign in to search by street.') }}</p>
        @endunless
    </div>

    <div>
        <label for="{{ $idPrefix }}reference_point_id" class="block text-sm font-semibold text-brand">{{ __('Reference place') }}</label>
        <select id="{{ $idPrefix }}reference_point_id" name="reference_point_id" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            <option value="">{{ __('Choose a school or work area') }}</option>
            @foreach ($referencePoints as $point)
                <option value="{{ $point->id }}" @selected((string) ($filters['reference_point_id'] ?? '') === (string) $point->id)>{{ $point->name }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('reference_point_id')" class="mt-1" />
        <a href="{{ route('place-suggestions.create') }}" rel="nofollow" class="mt-1 inline-block text-xs leading-5 text-muted underline underline-offset-2 hover:text-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('Not listed? Suggest a place') }}</a>
    </div>

    <fieldset>
        <legend class="text-sm font-semibold text-brand">{{ __('Monthly rent (₱)') }}</legend>
        <div class="mt-1 grid grid-cols-2 gap-2">
            <div>
                <label for="{{ $idPrefix }}min_rent" class="sr-only">{{ __('Minimum monthly rent') }}</label>
                <input id="{{ $idPrefix }}min_rent" name="min_rent" type="number" min="500" max="200000" step="100" value="{{ $filters['min_rent'] ?? '' }}" placeholder="{{ __('Min') }}" class="block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            </div>
            <div>
                <label for="{{ $idPrefix }}max_rent" class="sr-only">{{ __('Maximum monthly rent') }}</label>
                <input id="{{ $idPrefix }}max_rent" name="max_rent" type="number" min="500" max="200000" step="100" value="{{ $filters['max_rent'] ?? '' }}" placeholder="{{ __('Max') }}" class="block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            </div>
        </div>
        <x-input-error :messages="$errors->get('min_rent')" class="mt-1" />
        <x-input-error :messages="$errors->get('max_rent')" class="mt-1" />
    </fieldset>

    <div>
        <label for="{{ $idPrefix }}room_type" class="block text-sm font-semibold text-brand">{{ __('Room type') }}</label>
        <select id="{{ $idPrefix }}room_type" name="room_type" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
            <option value="">{{ __('Any type') }}</option>
            @foreach (['private' => 'Private', 'shared' => 'Shared', 'studio' => 'Studio'] as $value => $label)
                <option value="{{ $value }}" @selected(($filters['room_type'] ?? '') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>

    @php($moreCount = collect($filters)->only(['walking_minutes', 'gender_policy', 'curfew', 'visitors_allowed', 'pets_allowed', 'minimum_stay'])->filter()->count() + count($filters['utilities'] ?? []) + (($filters['availability'] ?? 'available') === 'available' ? 0 : 1) + (($filters['sort'] ?? 'newest') === 'newest' ? 0 : 1))
    <details @if ($isBar) x-data x-on:click.outside="$el.open = false" x-on:keydown.escape="$el.open = false" @endif class="{{ $isBar ? 'lg:col-start-1 lg:row-start-2' : 'border-t border-line-soft pt-4' }}" @if ((! $isBar && $moreCount > 0) || $errors->hasAny(['walking_minutes', 'utilities', 'utilities.*', 'sort'])) open @endif>
        <summary class="w-fit cursor-pointer rounded-xl py-1 text-sm font-semibold text-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold">{{ __('More filters') }}@if ($moreCount > 0) ({{ $moreCount }})@endif</summary>
        <div class="{{ $isBar ? 'absolute inset-x-0 top-full mt-2 grid gap-5 rounded-2xl border border-line bg-white p-5 shadow-xl lg:grid-cols-3' : 'mt-4 space-y-5' }}">
            <div>
                <label for="{{ $idPrefix }}walking_minutes" class="block text-sm font-semibold text-brand">{{ __('Approx. walking time') }}</label>
                <select id="{{ $idPrefix }}walking_minutes" name="walking_minutes" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Any distance') }}</option>
                    @foreach (\App\Services\ListingSearch::WALKING_TIMES as $value => $label)
                        <option value="{{ $value }}" @selected((string) ($filters['walking_minutes'] ?? '') === (string) $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('walking_minutes')" class="mt-1" />
            </div>

            <fieldset>
                <legend class="text-sm font-semibold text-brand">{{ __('Included utilities') }}</legend>
                <div class="mt-2 space-y-2">
                    @foreach (\App\Services\ListingSearch::UTILITIES as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-body">
                            <input type="checkbox" name="utilities[]" value="{{ $value }}" @checked(in_array($value, $filters['utilities'] ?? [], true)) class="rounded border-field text-brand focus:ring-gold">
                            {{ __($label) }}
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('utilities')" class="mt-1" />
                <x-input-error :messages="$errors->get('utilities.*')" class="mt-1" />
            </fieldset>

            <fieldset>
                <legend class="text-sm font-semibold text-brand">{{ __('Amenities') }}</legend>
                <div class="mt-2 grid gap-2 {{ $isBar ? 'lg:grid-cols-2' : '' }}">
                    @foreach (\App\Services\ListingSearch::AMENITIES as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-body">
                            <input type="checkbox" name="utilities[]" value="{{ $value }}" @checked(in_array($value, $filters['utilities'] ?? [], true)) class="rounded border-field text-brand focus:ring-gold">
                            {{ __($label) }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <label for="{{ $idPrefix }}gender_policy" class="block text-sm font-semibold text-brand">{{ __('Gender policy') }}</label>
                <select id="{{ $idPrefix }}gender_policy" name="gender_policy" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Any policy') }}</option>
                    @foreach (['any' => 'Any gender', 'women_only' => 'Women only', 'men_only' => 'Men only'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['gender_policy'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="{{ $idPrefix }}curfew" class="block text-sm font-semibold text-brand">{{ __('Curfew') }}</label>
                <select id="{{ $idPrefix }}curfew" name="curfew" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Any curfew') }}</option>
                    <option value="none" @selected(($filters['curfew'] ?? '') === 'none')>{{ __('No curfew') }}</option>
                    @foreach (['20:00' => '8:00 PM or later', '21:00' => '9:00 PM or later', '22:00' => '10:00 PM or later', '23:00' => '11:00 PM or later'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['curfew'] ?? '') === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>

            <fieldset>
                <legend class="text-sm font-semibold text-brand">{{ __('House rules') }}</legend>
                <div class="mt-2 space-y-2">
                    @foreach (['visitors_allowed' => 'Visitors allowed', 'pets_allowed' => 'Pets allowed'] as $name => $label)
                        <label class="flex items-center gap-2 text-sm text-body">
                            <input type="checkbox" name="{{ $name }}" value="1" @checked(isset($filters[$name])) class="rounded border-field text-brand focus:ring-gold">
                            {{ __($label) }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-xs leading-5 text-muted">{{ __('Shows only rooms whose landlord has stated the rule.') }}</p>
            </fieldset>

            <div>
                <label for="{{ $idPrefix }}minimum_stay" class="block text-sm font-semibold text-brand">{{ __('Minimum stay') }}</label>
                <select id="{{ $idPrefix }}minimum_stay" name="minimum_stay" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Any minimum stay') }}</option>
                    @foreach (\App\Services\ListingSearch::MINIMUM_STAYS as $months)
                        <option value="{{ $months }}" @selected((string) ($filters['minimum_stay'] ?? '') === $months)>{{ trans_choice(':count month or less|:count months or less', (int) $months) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="{{ $idPrefix }}availability" class="block text-sm font-semibold text-brand">{{ __('Availability') }}</label>
                <select id="{{ $idPrefix }}availability" name="availability" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="available" @selected(($filters['availability'] ?? 'available') === 'available')>{{ __('Available now') }}</option>
                    <option value="soon" @selected(($filters['availability'] ?? '') === 'soon')>{{ __('Opening soon') }}</option>
                    <option value="any" @selected(($filters['availability'] ?? '') === 'any')>{{ __('Any availability') }}</option>
                </select>
            </div>

            <div>
                <label for="{{ $idPrefix }}sort" class="block text-sm font-semibold text-brand">{{ __('Sort by') }}</label>
                <select id="{{ $idPrefix }}sort" name="sort" class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">
                    <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('Newest') }}</option>
                    <option value="rent" @selected(($filters['sort'] ?? '') === 'rent')>{{ __('Lowest rent') }}</option>
                    <option value="distance" @selected(($filters['sort'] ?? '') === 'distance')>{{ __('Closest to reference') }}</option>
                </select>
                <x-input-error :messages="$errors->get('sort')" class="mt-1" />
            </div>
        </div>
    </details>

    <div class="flex items-center gap-4 {{ $isBar ? 'pt-6' : 'border-t border-line-soft pt-4' }}">
        <button type="submit" class="btn btn-main flex-1">{{ __('Apply filters') }}</button>
        <a href="{{ route('listings.search') }}" class="link">{{ __('Clear') }}</a>
    </div>
</form>

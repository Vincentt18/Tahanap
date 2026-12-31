<div>
    <x-input-label for="name" :value="__('Room name')" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $room?->name)" maxlength="100" required />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

@php($opensOn = $room?->opensOn())
<div class="space-y-5" x-data="{ roomType: {{ Js::from(old('room_type', $room?->room_type ?? 'private')) }}, isAvailable: {{ Js::from((string) (int) old('is_available', ($room?->is_available ?? true) && ! $opensOn)) }} }">
<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="room_type" :value="__('Room type')" />
        <select id="room_type" x-model="roomType" name="room_type" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
            @foreach (['private' => 'Private room', 'shared' => 'Shared room', 'studio' => 'Studio'] as $value => $label)
                <option value="{{ $value }}" @selected(old('room_type', $room?->room_type ?? 'private') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('room_type')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="gender_policy" :value="__('Gender policy')" />
        <select id="gender_policy" name="gender_policy" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
            @foreach (['any' => 'Any gender', 'women_only' => 'Women only', 'men_only' => 'Men only'] as $value => $label)
                <option value="{{ $value }}" @selected(old('gender_policy', $room?->gender_policy ?? 'any') === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('gender_policy')" class="mt-2" />
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="monthly_rent" :value="__('Monthly rent (₱)')" />
        <x-text-input id="monthly_rent" name="monthly_rent" type="number" min="500" max="200000" step="1" class="mt-1 block w-full" :value="old('monthly_rent', $room?->monthly_rent)" required />
        <x-input-error :messages="$errors->get('monthly_rent')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="deposit" :value="__('Deposit (₱)')" />
        <x-text-input id="deposit" name="deposit" type="number" min="0" max="200000" step="1" class="mt-1 block w-full" :value="old('deposit', $room?->deposit ?? 0)" required />
        <x-input-error :messages="$errors->get('deposit')" class="mt-2" />
    </div>
</div>

<div>
    <x-input-label for="monthly_utilities" :value="__('Estimated monthly utilities (₱, optional)')" />
    <x-text-input id="monthly_utilities" name="monthly_utilities" type="number" min="0" max="50000" step="1" class="mt-1 block w-full" :value="old('monthly_utilities', $room?->monthly_utilities)" aria-describedby="utilities-help" />
    <p id="utilities-help" class="mt-2 text-xs text-muted">{{ __('Used for the move-in cost shown to tenants. Enter 0 if utilities are included in the rent.') }}</p>
    <x-input-error :messages="$errors->get('monthly_utilities')" class="mt-2" />
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="capacity" :value="__('Occupants per room')" />
        <x-text-input id="capacity" name="capacity" type="number" min="1" max="12" step="1" class="mt-1 block w-full" :value="old('capacity', $room?->capacity ?? 1)" required />
        <x-input-error :messages="$errors->get('capacity')" class="mt-2" />
    </div>
    <div x-show="roomType === 'shared'">
        <x-input-label for="occupied_beds" :value="__('Beds already taken')" />
        <x-text-input id="occupied_beds" name="occupied_beds" type="number" min="0" max="12" step="1" class="mt-1 block w-full" :value="old('occupied_beds', $room?->occupied_beds ?? 0)" aria-describedby="occupied-beds-help" />
        <p id="occupied-beds-help" class="mt-2 text-xs text-muted">{{ __('Tenants see how many beds are left. The room shows as full when every bed is taken.') }}</p>
        <x-input-error :messages="$errors->get('occupied_beds')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="curfew" :value="__('Curfew (optional)')" />
        <x-text-input id="curfew" name="curfew" type="time" class="mt-1 block w-full" :value="old('curfew', $room?->curfew ? substr($room->curfew, 0, 5) : '')" />
        <x-input-error :messages="$errors->get('curfew')" class="mt-2" />
    </div>
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <x-input-label for="is_available" :value="__('Availability')" />
        <select id="is_available" x-model="isAvailable" name="is_available" required class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
            <option value="1" @selected(old('is_available', ($room?->is_available ?? true) && ! $opensOn))>{{ __('Available now') }}</option>
            <option value="0" @selected(! old('is_available', ($room?->is_available ?? true) && ! $opensOn))>{{ __('Not available') }}</option>
        </select>
        <x-input-error :messages="$errors->get('is_available')" class="mt-2" />
    </div>
    <div x-show="isAvailable === '0'">
        <x-input-label for="available_from" :value="__('Available from (optional)')" />
        <x-text-input id="available_from" name="available_from" type="date" min="{{ today()->addDay()->format('Y-m-d') }}" class="mt-1 block w-full" :value="old('available_from', $opensOn?->format('Y-m-d'))" aria-describedby="available-from-help" />
        <p id="available-from-help" class="mt-2 text-xs text-muted">{{ __('Tenants will see this date. Choose “Available now” when the room is ready.') }}</p>
        <x-input-error :messages="$errors->get('available_from')" class="mt-2" />
    </div>
</div>
</div>

<fieldset class="space-y-5 border-t border-line-soft pt-5">
    <legend class="sr-only">{{ __('House rules') }}</legend>
    <div>
        <h2 class="font-bold text-brand" aria-hidden="true">{{ __('House rules') }}</h2>
        <p class="mt-1 text-xs leading-5 text-muted">{{ __('All optional. Tenants see only the rules you state, and can search by them.') }}</p>
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <x-input-label for="visitor_rule" :value="__('Visitors')" />
            <select id="visitor_rule" name="visitor_rule" class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                <option value="">{{ __('Not stated') }}</option>
                @foreach (\App\Models\Room::VISITOR_RULES as $value => $label)
                    <option value="{{ $value }}" @selected(old('visitor_rule', $room?->visitor_rule) === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('visitor_rule')" class="mt-2" />
        </div>
        @foreach (['pets_allowed' => ['Pets', 'Pets allowed', 'No pets'], 'smoking_allowed' => ['Smoking', 'Smoking allowed', 'No smoking']] as $name => [$title, $yes, $no])
            @php($answer = old($name, $room?->{$name}))
            <div>
                <x-input-label :for="$name" :value="__($title)" />
                <select id="{{ $name }}" name="{{ $name }}" class="mt-1 block w-full rounded-xl border-field focus:border-brand focus:ring-brand">
                    <option value="">{{ __('Not stated') }}</option>
                    <option value="1" @selected($answer !== null && (bool) $answer)>{{ __($yes) }}</option>
                    <option value="0" @selected($answer !== null && ! $answer)>{{ __($no) }}</option>
                </select>
                <x-input-error :messages="$errors->get($name)" class="mt-2" />
            </div>
        @endforeach
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="minimum_stay_months" :value="__('Minimum stay (months)')" />
            <x-text-input id="minimum_stay_months" name="minimum_stay_months" type="number" min="1" max="24" step="1" class="mt-1 block w-full" :value="old('minimum_stay_months', $room?->minimum_stay_months)" />
            <x-input-error :messages="$errors->get('minimum_stay_months')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="advance_months" :value="__('Advance rent (months)')" />
            <x-text-input id="advance_months" name="advance_months" type="number" min="1" max="12" step="1" class="mt-1 block w-full" :value="old('advance_months', $room?->advance_months)" aria-describedby="advance-help" />
            <p id="advance-help" class="mt-2 text-xs text-muted">{{ __('Include the first month. It is added to the move-in cost shown to tenants.') }}</p>
            <x-input-error :messages="$errors->get('advance_months')" class="mt-2" />
        </div>
    </div>
</fieldset>

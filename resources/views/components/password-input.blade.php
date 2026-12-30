<div x-data="{ isShown: false }" class="relative mt-1">
    <x-text-input type="password" x-bind:type="isShown ? 'text' : 'password'" {{ $attributes->merge(['class' => 'block w-full pe-14']) }} />
    <button type="button" x-cloak x-on:click="isShown = ! isShown" x-bind:aria-pressed="isShown.toString()" aria-label="{{ __('Show password') }}" title="{{ __('Show password') }}" class="absolute inset-y-0 end-0 grid w-12 place-items-center rounded-xl text-muted hover:text-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gold">
        <x-icon name="eye" x-show="! isShown" />
        <x-icon name="eye-off" x-show="isShown" />
    </button>
</div>

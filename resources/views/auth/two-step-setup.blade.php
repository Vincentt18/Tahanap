<x-guest-layout>
    <x-slot name="title">{{ __('Set up two-step sign-in') }}</x-slot>
    <h1 class="text-2xl font-bold tracking-tight text-brand">{{ $isReplacing ? __('Use a new phone') : __('Set up two-step sign-in') }}</h1>
    <p class="mt-2 text-sm leading-6 text-muted">{{ __('Admins can open private documents. With two-step sign-in, signing in needs your password and a code from your phone.') }}</p>

    <ol class="mt-5 list-decimal space-y-4 pl-5 text-sm leading-6 text-body">
        <li>{{ __('Install an authenticator app on your phone, such as Google Authenticator or Microsoft Authenticator.') }}</li>
        <li>
            {{ __('In the app, choose to enter a setup key. Type any account name and this key:') }}
            <p data-setup-key class="mt-2 select-all break-words rounded-xl bg-cream px-4 py-3 text-center font-mono text-base font-semibold tracking-wide text-brand">{{ chunk_split($secret, 4, ' ') }}</p>
            <a href="{{ $setupUrl }}" class="link mt-2 inline-block">{{ __('On your phone now? Add it to the app') }}</a>
        </li>
        <li>{{ __('Type the 6-digit code that the app shows.') }}</li>
    </ol>

    <form method="POST" action="{{ route('two-step.enable') }}" class="mt-5">
        @csrf
        <x-input-label for="code" :value="__('Code')" />
        <x-text-input id="code" name="code" type="text" inputmode="numeric" class="mt-1 block w-full text-lg tracking-[0.2em]" maxlength="7" required autocomplete="one-time-code" />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
        @if ($isReplacing)
            <x-input-label for="current_password" :value="__('Current Password')" class="mt-4" />
            <x-text-input id="current_password" name="current_password" type="password" class="mt-1 block w-full" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        @endif
        <button type="submit" class="btn btn-main mt-5 w-full">{{ __('Turn on') }}</button>
    </form>

    @if ($isReplacing || auth()->user()->hasTurnedOffTwoStepSignIn())
        <p class="mt-4 text-center text-sm"><a href="{{ route('profile.edit') }}" class="link">{{ __('Cancel') }}</a></p>
    @else
        <form method="POST" action="{{ route('two-step.turn-off') }}" class="mt-3">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-secondary w-full">{{ __('Not now') }}</button>
        </form>
        <p class="mt-3 text-center text-xs leading-5 text-muted">{{ __('You can turn it on or off later in your profile, under Security.') }}</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="link">{{ __('Log Out') }}</button>
        </form>
    @endif
</x-guest-layout>

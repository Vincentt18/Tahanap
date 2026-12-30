<x-guest-layout>
    <x-slot name="title">{{ __('Set up two-step sign-in') }}</x-slot>
    <h1 class="text-2xl font-bold tracking-tight text-[#123f42]">{{ $isReplacing ? __('Use a new phone') : __('Set up two-step sign-in') }}</h1>
    <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Admins can open private documents, so signing in needs your password and a code from your phone.') }}</p>

    <ol class="mt-5 list-decimal space-y-4 pl-5 text-sm leading-6 text-[#40575a]">
        <li>{{ __('Install an authenticator app on your phone, such as Google Authenticator or Microsoft Authenticator.') }}</li>
        <li>
            {{ __('In the app, choose to enter a setup key. Type any account name and this key:') }}
            <p data-setup-key class="mt-2 select-all break-words rounded-xl bg-[#f7f5ef] px-4 py-3 text-center font-mono text-base font-semibold tracking-wide text-[#123f42]">{{ chunk_split($secret, 4, ' ') }}</p>
            <a href="{{ $setupUrl }}" class="mt-2 inline-block font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('On your phone now? Add it to the app') }}</a>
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
        <button type="submit" class="mt-5 w-full rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Turn on') }}</button>
    </form>

    @if ($isReplacing)
        <p class="mt-4 text-center text-sm"><a href="{{ route('profile.edit') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Cancel') }}</a></p>
    @else
        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Log Out') }}</button>
        </form>
    @endif
</x-guest-layout>

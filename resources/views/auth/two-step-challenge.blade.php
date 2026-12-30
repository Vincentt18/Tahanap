<x-guest-layout>
    <x-slot name="title">{{ __('Enter your code') }}</x-slot>
    <h1 class="text-2xl font-bold tracking-tight text-brand">{{ __('Enter your code') }}</h1>
    <p class="mt-2 text-sm leading-6 text-muted">{{ __('Open the authenticator app on your phone and type the 6-digit code for Tahanap.') }}</p>

    <form method="POST" action="{{ route('two-step.verify') }}" class="mt-6">
        @csrf
        <x-input-label for="code" :value="__('Code')" />
        <x-text-input id="code" name="code" type="text" class="mt-1 block w-full text-lg tracking-[0.2em]" maxlength="20" required autofocus autocomplete="one-time-code" autocapitalize="none" spellcheck="false" aria-describedby="code-help" />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
        <p id="code-help" class="mt-2 text-xs leading-5 text-muted">{{ __('No phone? Type one of your recovery codes instead. Each one works once.') }}</p>
        <button type="submit" class="btn btn-main mt-5 w-full">{{ __('Continue') }}</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="link">{{ __('Log Out') }}</button>
    </form>
</x-guest-layout>

<x-guest-layout>
    <x-slot name="title">{{ __('Enter your code') }}</x-slot>
    <h1 class="text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Enter your code') }}</h1>
    <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Open the authenticator app on your phone and type the 6-digit code for Tahanap.') }}</p>

    <form method="POST" action="{{ route('two-step.verify') }}" class="mt-6">
        @csrf
        <x-input-label for="code" :value="__('Code')" />
        <x-text-input id="code" name="code" type="text" class="mt-1 block w-full text-lg tracking-[0.2em]" maxlength="20" required autofocus autocomplete="one-time-code" autocapitalize="none" spellcheck="false" aria-describedby="code-help" />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
        <p id="code-help" class="mt-2 text-xs leading-5 text-[#52676a]">{{ __('No phone? Type one of your recovery codes instead. Each one works once.') }}</p>
        <button type="submit" class="mt-5 w-full rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Continue') }}</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Log Out') }}</button>
    </form>
</x-guest-layout>

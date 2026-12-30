<x-guest-layout>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Welcome back') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Log in to Tahanap') }}</h1>
        <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Your next place to call home is a few steps away.') }}</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4 flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex items-center text-sm text-[#52676a]">
                <input id="remember_me" type="checkbox" class="rounded border-[#b8c5c3] text-[#123f42] shadow-sm focus:ring-[#c57d2a]" name="remember">
                <span class="ms-2">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-medium text-[#123f42] underline decoration-[#c57d2a] underline-offset-2" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <x-primary-button class="mt-6 w-full">{{ __('Log in') }}</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-[#52676a]">
        {{ __('New to Tahanap?') }}
        <a class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2" href="{{ route('register') }}">{{ __('Create an account') }}</a>
    </p>
</x-guest-layout>

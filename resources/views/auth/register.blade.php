<x-guest-layout>
    <div class="mb-7">
        <p class="text-sm font-semibold uppercase tracking-[0.16em] text-[#b66b1e]">{{ __('Join Tahanap') }}</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Create your account') }}</h1>
        <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('Find a room or share a welcoming place to stay.') }}</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        @php($selectedRole = old('role', request()->query('role') === 'landlord' ? 'landlord' : 'tenant'))
        <fieldset class="mb-5">
            <legend class="text-sm font-medium text-gray-700">{{ __('What brings you here?') }}</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                @foreach (['tenant' => ['search', __('I need a room')], 'landlord' => ['home', __('I have a room to rent')]] as $value => [$icon, $label])
                    <label class="flex cursor-pointer items-center gap-3 rounded-2xl border-2 border-[#d6d2c8] bg-white p-4 text-sm font-semibold text-[#123f42] transition hover:border-[#123f42] has-[:checked]:border-[#123f42] has-[:checked]:bg-[#eaf2ef] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[#c57d2a]">
                        <input type="radio" name="role" value="{{ $value }}" required @checked($selectedRole === $value) class="border-[#b8c5c3] text-[#123f42] focus:ring-0 focus:ring-offset-0">
                        <x-icon :name="$icon" class="h-6 w-6" />
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
            <p class="mt-2 text-xs leading-5 text-[#52676a]">{{ __('Landlord listings are reviewed before they appear publicly.') }}</p>
        </fieldset>

        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="phone" :value="__('Phone number (optional)')" />
            <x-text-input id="phone" class="mt-1 block w-full" type="tel" name="phone" :value="old('phone')" maxlength="30" autocomplete="tel" placeholder="0917 123 4567" aria-describedby="phone-help" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            <p id="phone-help" class="mt-2 text-xs leading-5 text-[#52676a]">{{ __('If you publish a listing, users with a verified email can see this number on it.') }}</p>
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-5">
            <label for="privacy_consent" class="flex items-start gap-3 text-sm leading-6 text-[#40575a]">
                <input id="privacy_consent" type="checkbox" name="privacy_consent" value="1" @checked(old('privacy_consent')) required class="mt-1 rounded border-[#b8c5c3] text-[#123f42] focus:ring-[#c57d2a]">
                <span>{{ __('I agree to the') }} <a href="{{ route('terms') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Terms of Use') }}</a> {{ __('and the') }} <a href="{{ route('privacy') }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Privacy Notice') }}</a> {{ __('and consent to Tahanap using my account information to provide the service.') }}</span>
            </label>
            <x-input-error :messages="$errors->get('privacy_consent')" class="mt-2" />
        </div>

        <x-primary-button class="mt-6 w-full">{{ __('Create account') }}</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-[#52676a]">
        {{ __('Already have an account?') }}
        <a class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2" href="{{ route('login') }}">{{ __('Log in') }}</a>
    </p>
</x-guest-layout>

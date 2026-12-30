<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">{{ __('Two-step sign-in') }}</h2>
        <p class="mt-1 text-sm text-gray-600">{{ __('On since :date. Signing in needs a code from your phone.', ['date' => $user->two_factor_confirmed_at->format('M j, Y')]) }}</p>
        <p class="mt-1 text-sm text-gray-600">{{ trans_choice('You have :count recovery code left.|You have :count recovery codes left.', count($user->two_factor_recovery_codes ?? [])) }}</p>
    </header>

    <p class="mt-4"><a href="{{ route('two-step.setup') }}" class="text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-4">{{ __('Use a new phone') }}</a></p>

    <form method="post" action="{{ route('two-step.recovery-codes.replace') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="two_step_current_password" :value="__('Current Password')" />
            <x-text-input id="two_step_current_password" name="current_password" type="password" class="mt-1 block w-full" required autocomplete="current-password" />
            <x-input-error :messages="$errors->twoStep->get('current_password')" class="mt-2" />
        </div>
        <x-primary-button>{{ __('Make new recovery codes') }}</x-primary-button>
        <p class="text-sm text-gray-600">{{ __('Your old recovery codes will stop working.') }}</p>
    </form>
</section>

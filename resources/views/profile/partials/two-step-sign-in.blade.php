<section>
    <header>
        <h2 class="text-lg font-bold text-brand">{{ __('Two-step sign-in') }}</h2>
        <p class="mt-1 text-sm text-muted">{{ __('On since :date. Signing in needs a code from your phone.', ['date' => $user->two_factor_confirmed_at->format('M j, Y')]) }}</p>
        <p class="mt-1 text-sm text-muted">{{ trans_choice('You have :count recovery code left.|You have :count recovery codes left.', count($user->two_factor_recovery_codes ?? [])) }}</p>
    </header>

    <p class="mt-4"><a href="{{ route('two-step.setup') }}" class="link">{{ __('Use a new phone') }}</a></p>

    <form method="post" action="{{ route('two-step.recovery-codes.replace') }}" class="mt-6 space-y-4">
        @csrf
        <div>
            <x-input-label for="two_step_current_password" :value="__('Current Password')" />
            <x-password-input id="two_step_current_password" name="current_password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->twoStep->get('current_password')" class="mt-2" />
        </div>
        <x-primary-button>{{ __('Make new recovery codes') }}</x-primary-button>
        <p class="text-sm text-muted">{{ __('Your old recovery codes will stop working.') }}</p>
    </form>
</section>

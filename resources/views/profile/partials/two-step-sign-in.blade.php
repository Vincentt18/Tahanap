<section>
    <header>
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-lg font-bold text-brand">{{ __('Two-step sign-in') }}</h2>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $user->hasTwoStepSignIn() ? 'bg-good-soft text-good' : 'bg-warn-soft text-warn' }}">{{ $user->hasTwoStepSignIn() ? __('On') : __('Off') }}</span>
        </div>
        @if ($user->hasTwoStepSignIn())
            <p class="mt-1 text-sm text-muted">{{ __('On since :date. Signing in needs a code from your phone.', ['date' => $user->two_factor_confirmed_at->format('M j, Y')]) }}</p>
            <p class="mt-1 text-sm text-muted">{{ trans_choice('You have :count recovery code left.|You have :count recovery codes left.', count($user->two_factor_recovery_codes ?? [])) }}</p>
        @else
            <p class="mt-1 text-sm leading-6 text-muted">{{ __('Anyone who learns your password can open your admin account, including private documents. Turn this on to also ask for a code from your phone.') }}</p>
        @endif
    </header>

    @if ($user->hasTwoStepSignIn())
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

        <form method="post" action="{{ route('two-step.turn-off') }}" class="mt-8 space-y-4 border-t border-line-soft pt-6">
            @csrf
            @method('delete')
            <h3 class="font-bold text-brand">{{ __('Turn off two-step sign-in') }}</h3>
            <p class="text-sm leading-6 text-muted">{{ __('You will sign in with only your password. Your recovery codes will stop working.') }}</p>
            <div>
                <x-input-label for="turn_off_current_password" :value="__('Current Password')" />
                <x-password-input id="turn_off_current_password" name="current_password" required autocomplete="current-password" />
                <x-input-error :messages="$errors->twoStepOff->get('current_password')" class="mt-2" />
            </div>
            <x-danger-button>{{ __('Turn off') }}</x-danger-button>
        </form>
    @else
        <a href="{{ route('two-step.setup') }}" class="btn btn-main mt-5">{{ __('Turn on') }}</a>
    @endif
</section>

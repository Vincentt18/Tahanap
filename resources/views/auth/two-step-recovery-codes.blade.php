<x-guest-layout>
    <x-slot name="title">{{ __('Save your recovery codes') }}</x-slot>
    <h1 class="text-2xl font-bold tracking-tight text-brand">{{ __('Save your recovery codes') }}</h1>
    <p class="mt-2 text-sm leading-6 text-muted">{{ __('If you lose your phone, these codes let you sign in. Each one works once. Write them down or save them somewhere safe. They are shown only now.') }}</p>

    <ul data-recovery-codes class="mt-5 grid grid-cols-2 gap-2 rounded-xl bg-cream p-4 text-center font-mono text-sm font-semibold text-brand">
        @foreach ($recoveryCodes as $recoveryCode)
            <li class="select-all">{{ $recoveryCode }}</li>
        @endforeach
    </ul>

    <a href="{{ route('dashboard') }}" class="btn btn-main mt-6 block text-center">{{ __('I saved them') }}</a>
</x-guest-layout>

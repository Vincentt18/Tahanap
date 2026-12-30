<x-guest-layout>
    <x-slot name="title">{{ __('Save your recovery codes') }}</x-slot>
    <h1 class="text-2xl font-bold tracking-tight text-[#123f42]">{{ __('Save your recovery codes') }}</h1>
    <p class="mt-2 text-sm leading-6 text-[#52676a]">{{ __('If you lose your phone, these codes let you sign in. Each one works once. Write them down or save them somewhere safe. They are shown only now.') }}</p>

    <ul data-recovery-codes class="mt-5 grid grid-cols-2 gap-2 rounded-xl bg-[#f7f5ef] p-4 text-center font-mono text-sm font-semibold text-[#123f42]">
        @foreach ($recoveryCodes as $recoveryCode)
            <li class="select-all">{{ $recoveryCode }}</li>
        @endforeach
    </ul>

    <a href="{{ route('dashboard') }}" class="mt-6 block text-center rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('I saved them') }}</a>
</x-guest-layout>

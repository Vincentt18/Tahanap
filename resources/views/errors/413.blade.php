<x-guest-layout>
    <h1 class="text-3xl font-bold tracking-tight text-[#123f42]">{{ __('Upload too large') }}</h1>
    <p class="mt-3 text-sm leading-6 text-[#52676a]">{{ __('Those files are too large to send together, so nothing was saved. Go back and upload fewer or smaller files, then add the rest in another save.') }}</p>
    <a href="{{ url()->previous() }}" class="mt-6 inline-flex font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ __('Go back') }}</a>
</x-guest-layout>

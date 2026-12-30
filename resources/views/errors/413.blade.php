<x-error-layout code="413" :title="__('Upload too large')">
    {{ __('Those files are too large to send together, so nothing was saved. Go back and upload fewer or smaller files, then add the rest in another save.') }}
    <x-slot name="actions"><a href="{{ url()->previous() }}" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Go back') }}</a></x-slot>
</x-error-layout>

<x-error-layout code="419" :title="__('This page expired')">
    {{ __('You were away for a while, so nothing was sent. Go back, refresh the page, and try again.') }}
    <x-slot name="actions"><a href="{{ url()->previous() }}" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Go back') }}</a></x-slot>
</x-error-layout>

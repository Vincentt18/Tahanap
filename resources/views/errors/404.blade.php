<x-error-layout code="404" :title="__('Page not found')">
    {{ __('This page does not exist, or the listing is no longer available.') }}
    <x-slot name="actions"><a href="{{ url('/rooms') }}" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Find a room') }}</a></x-slot>
</x-error-layout>

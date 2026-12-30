<x-error-layout :code="$exception->getStatusCode()" :title="__('This could not be done')">
    {{ $exception->getMessage() !== '' ? __($exception->getMessage()) : __('Go back and check the page before trying again.') }}
    <x-slot name="actions"><a href="{{ url()->previous() }}" class="rounded-xl bg-[#123f42] px-5 py-3 text-sm font-semibold text-white hover:bg-[#0d3032] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Go back') }}</a></x-slot>
</x-error-layout>

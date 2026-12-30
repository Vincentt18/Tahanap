<x-error-layout :code="$exception->getStatusCode()" :title="__('This could not be done')">
    {{ $exception->getMessage() !== '' ? __($exception->getMessage()) : __('Go back and check the page before trying again.') }}
    <x-slot name="actions"><a href="{{ url()->previous() }}" class="btn btn-main">{{ __('Go back') }}</a></x-slot>
</x-error-layout>

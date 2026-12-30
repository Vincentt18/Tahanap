<x-error-layout code="419" :title="__('This page expired')">
    {{ __('You were away for a while, so nothing was sent. Go back, refresh the page, and try again.') }}
    <x-slot name="actions"><a href="{{ url()->previous() }}" class="btn btn-main">{{ __('Go back') }}</a></x-slot>
</x-error-layout>

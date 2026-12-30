<x-error-layout code="429" :title="__('Too many tries')">
    {{ __('Please wait a few minutes before trying again.') }}
    <x-slot name="actions"><a href="{{ url()->previous() }}" class="btn btn-main">{{ __('Go back') }}</a></x-slot>
</x-error-layout>

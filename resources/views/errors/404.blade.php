<x-error-layout code="404" :title="__('Page not found')">
    {{ __('This page does not exist, or the listing is no longer available.') }}
    <x-slot name="actions"><a href="{{ url('/rooms') }}" class="btn btn-main">{{ __('Find a room') }}</a></x-slot>
</x-error-layout>

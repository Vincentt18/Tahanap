<x-error-layout code="413" :title="__('Upload too large')">
    {{ __('Those files are too large to send together, so nothing was saved. Go back and upload fewer or smaller files, then add the rest in another save.') }}
    <x-slot name="actions"><a href="{{ url()->previous() }}" class="btn btn-main">{{ __('Go back') }}</a></x-slot>
</x-error-layout>

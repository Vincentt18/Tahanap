@props(['name', 'labelledby', 'show' => false])
<dialog
    x-data
    x-init="if (@js($show)) $el.showModal()"
    x-on:open-modal.window="if ($event.detail === @js($name)) $el.showModal()"
    x-on:close="$el.close()"
    x-on:click.self="$el.close()"
    aria-labelledby="{{ $labelledby }}"
    {{ $attributes->merge(['class' => 'dialog-card']) }}
>
    {{ $slot }}
</dialog>

@props(['count'])
@if ($count > 0)
    <span {{ $attributes->merge(['class' => 'grid h-6 min-w-6 shrink-0 place-items-center rounded-full bg-gold-dark px-1.5 text-xs font-bold leading-none text-white']) }}><span aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span><span class="sr-only">{{ __(':count waiting', ['count' => $count]) }}</span></span>
@endif

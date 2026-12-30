@props(['href', 'icon', 'value', 'label', 'isUrgent' => false])
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'flex min-w-0 flex-col gap-2 rounded-2xl border p-3 transition hover:border-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold sm:flex-row sm:items-center sm:gap-4 sm:p-5 '.($isUrgent ? 'border-warn-line bg-warn-soft' : 'border-line bg-white')]) }}>
    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl sm:h-11 sm:w-11 {{ $isUrgent ? 'bg-gold-dark text-white' : 'bg-brand-soft text-brand' }}"><x-icon :name="$icon" /></span>
    <span class="min-w-0">
        <span class="block break-words text-xl font-bold leading-tight text-brand">{{ $value }}</span>
        <span class="mt-0.5 block break-words text-xs text-muted sm:text-sm">{{ $label }}</span>
    </span>
</a>

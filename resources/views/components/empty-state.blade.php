@props(['icon', 'title', 'text' => null, 'href' => null, 'action' => null, 'heading' => 'h2', 'compact' => false])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-field bg-white px-6 text-center '.($compact ? 'py-8' : 'py-12')]) }}>
    <svg viewBox="0 0 160 96" class="mx-auto {{ $compact ? 'h-20' : 'h-28' }}" aria-hidden="true">
        <ellipse cx="80" cy="84" rx="74" ry="10" class="fill-brand-soft" />
        <circle cx="128" cy="18" r="9" class="fill-gold-light" />
        <path d="M18 84c0-14 5-24 12-24s12 10 12 24Z" class="fill-brand-line" />
        <path d="M122 84c0-11 4-19 10-19s10 8 10 19Z" class="fill-brand-line" />
        <path d="M52 44v40h56V44L80 20Z" class="fill-white stroke-brand" stroke-width="2.5" stroke-linejoin="round" />
        <path d="M44 48 80 16l36 32" class="fill-none stroke-gold" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
        <svg x="66" y="44" width="28" height="28" class="text-brand"><x-icon :name="$icon" class="h-7 w-7" /></svg>
    </svg>
    <{{ $heading }} class="mt-4 text-lg font-semibold text-brand">{{ $title }}</{{ $heading }}>
    @if ($text)
        <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-muted">{{ $text }}</p>
    @endif
    @if ($href)
        <a href="{{ $href }}" class="btn btn-main mt-5">{{ $action }}</a>
    @endif
</div>

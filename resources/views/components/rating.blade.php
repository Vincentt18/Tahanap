@props(['average', 'count'])

<span {{ $attributes->merge(['class' => 'text-sm font-semibold text-warn']) }}>
    <span aria-hidden="true">★</span>
    {{ __(':rating out of 5', ['rating' => number_format((float) $average, 1)]) }} · {{ trans_choice(':count review|:count reviews', $count) }}
</span>

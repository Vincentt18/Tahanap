@php
    $javascriptTranslations = collect([
        'Map tiles could not be loaded. Check your internet connection.',
        'Approximate area only',
        'Approximate listing location',
        'Listing location',
        'Listing pin; drag to adjust its location',
        'Drag to adjust the listing location',
        'These files total :size MB. Choose up to :max MB per save.',
        'month',
    ])->mapWithKeys(fn (string $text): array => [$text => __($text)]);
@endphp
<script type="application/json" id="js-translations">{!! \Illuminate\Support\Js::encode($javascriptTranslations) !!}</script>

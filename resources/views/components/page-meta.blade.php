@props(['title', 'description' => null, 'image' => null, 'canonical' => null, 'indexable' => true])
@php
    $fullTitle = $title.' · Tahanap';
    $description ??= __('Find boarding houses and rooms for rent near your school or workplace. Compare rent, house rules, and walking time.');
    $canonical ??= url()->current();
    $image ??= asset('images/share.png');
@endphp
<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $description }}">
@if ($indexable)
    <link rel="canonical" href="{{ $canonical }}">
@else
    <meta name="robots" content="noindex">
@endif
<meta property="og:site_name" content="Tahanap">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:locale" content="{{ app()->getLocale() === 'fil' ? 'fil_PH' : 'en_PH' }}">
<meta name="twitter:card" content="summary_large_image">

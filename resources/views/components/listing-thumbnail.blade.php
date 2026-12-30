@props(['photo'])
@if ($photo)
    <img src="{{ $photo->thumbnailUrl() }}" alt="" loading="lazy" {{ $attributes->merge(['class' => 'shrink-0 rounded-xl bg-brand-soft object-cover']) }}>
@else
    <span {{ $attributes->merge(['class' => 'grid shrink-0 place-items-center rounded-xl bg-brand-soft text-brand']) }}><x-icon name="home" class="h-6 w-6" /></span>
@endif

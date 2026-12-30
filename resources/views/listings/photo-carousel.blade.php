@php($photoCount = $listing->photos->count())
@php($slides = $listing->photos->values()->map(fn ($photo, $index) => [
    'url' => $photo->url(),
    'label' => __('Photo :number of :total', ['number' => $index + 1, 'total' => $photoCount]),
    'action' => __('Show photo :number', ['number' => $index + 1]),
]))
<div role="region" aria-roledescription="carousel" aria-labelledby="gallery-heading" data-photo-carousel>
    @if ($photoCount === 1)
        <div class="aspect-[4/3] overflow-hidden rounded-2xl border border-[#e7e2d7] bg-white sm:aspect-[2/1]">
            <img src="{{ $slides[0]['url'] }}" alt="{{ $listing->photos->first()->alt_text ?? $listing->title }}" class="h-full w-full object-contain">
        </div>
    @else
        <div x-data="photoCarousel({{ Js::from($slides) }})" class="photo-carousel">
            <div class="mb-4 flex items-center justify-between gap-4">
                <p class="text-sm font-semibold text-[#52676a]" aria-live="polite" x-text="slides[open].label">{{ $slides[0]['label'] }}</p>
                <div class="flex gap-2">
                    <button type="button" x-on:click="step(-1)" aria-label="{{ __('Previous photo') }}" class="grid h-11 w-11 place-items-center rounded-xl bg-[#123f42] text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7" /></svg>
                    </button>
                    <button type="button" x-on:click="step(1)" aria-label="{{ __('Next photo') }}" class="grid h-11 w-11 place-items-center rounded-xl bg-[#123f42] text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7" /></svg>
                    </button>
                </div>
            </div>
            <div
                x-ref="row"
                x-on:keydown.left.prevent="step(-1)"
                x-on:keydown.right.prevent="step(1)"
                x-on:touchstart.passive="touchX = $event.changedTouches[0].clientX"
                x-on:touchend="swipe($event.changedTouches[0].clientX)"
                x-on:pointerleave="hover = -1"
                role="group"
                tabindex="0"
                aria-label="{{ __('Listing photos') }}"
                class="photo-carousel-row rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] focus-visible:ring-offset-2"
            >
                <div x-ref="strip" class="photo-carousel-strip" x-bind:class="{ 'is-still': still }" x-bind:style="stripStyle()">
                    <template x-for="(card, place) in cards" x-bind:key="card.key">
                        <button
                            type="button"
                            tabindex="-1"
                            class="photo-carousel-panel"
                            x-bind:style="panelStyle(place)"
                            x-bind:aria-label="slides[card.slide].action"
                            x-bind:aria-current="place + column === 0 ? 'true' : 'false'"
                            x-on:pointermove="hover = $event.pointerType === 'mouse' ? place + column : -1"
                            x-on:click="choose(place + column)"
                        >
                            <img x-bind:src="slides[card.slide].url" alt="" draggable="false">
                        </button>
                    </template>
                </div>
            </div>
            <noscript>
                @foreach ($slides as $slide)
                    <img src="{{ $slide['url'] }}" alt="{{ $slide['label'] }}" class="mt-3 w-full rounded-2xl">
                @endforeach
            </noscript>
        </div>
    @endif
</div>

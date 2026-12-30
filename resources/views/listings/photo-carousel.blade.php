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
        <div x-data="photoCarousel({{ Js::from($slides) }})" data-full-label="{{ __('View full photo') }}" class="photo-carousel">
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
                x-on:keydown.enter.self.prevent="showFull()"
                x-on:keydown.space.self.prevent="showFull()"
                x-on:touchstart.passive="startSwipe($event)"
                x-on:touchend="endSwipe($event)"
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
                            x-bind:aria-label="place + column === 0 ? $root.dataset.fullLabel : slides[card.slide].action"
                            x-bind:aria-current="place + column === 0 ? 'true' : 'false'"
                            x-on:pointermove="hover = $event.pointerType === 'mouse' ? place + column : -1"
                            x-on:click="choose(place + column, $event.detail > 1)"
                        >
                            <img x-bind:src="slides[card.slide].url" alt="" draggable="false">
                        </button>
                    </template>
                </div>
            </div>
            <dialog
                x-ref="fullPhoto"
                aria-label="{{ __('Listing photos') }}"
                x-on:click.self="$el.close()"
                x-on:close="isFull = false"
                x-on:keydown.left.prevent="step(-1)"
                x-on:keydown.right.prevent="step(1)"
                x-on:touchstart.passive="startSwipe($event)"
                x-on:touchend="endSwipe($event)"
                class="photo-carousel-full fixed inset-0 m-0 h-dvh max-h-none w-screen max-w-none items-center justify-center bg-transparent px-3 py-20 backdrop:bg-[#0b2325]/95 open:flex sm:px-20"
            >
                <template x-if="isFull">
                    <img x-bind:src="slides[open].url" x-bind:alt="slides[open].label" class="max-h-full max-w-full rounded-lg bg-white object-contain">
                </template>
                <p class="absolute left-4 top-6 text-sm font-semibold text-white" aria-live="polite" x-text="slides[open].label"></p>
                <button type="button" autofocus x-on:click="$refs.fullPhoto.close()" aria-label="{{ __('Close') }}" class="absolute right-4 top-4 grid h-11 w-11 place-items-center rounded-xl bg-[#123f42] text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
                </button>
                <button type="button" x-on:click="step(-1)" aria-label="{{ __('Previous photo') }}" class="absolute bottom-4 left-4 sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2 grid h-11 w-11 place-items-center rounded-xl bg-[#123f42] text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7" /></svg>
                </button>
                <button type="button" x-on:click="step(1)" aria-label="{{ __('Next photo') }}" class="absolute bottom-4 right-4 sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2 grid h-11 w-11 place-items-center rounded-xl bg-[#123f42] text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7" /></svg>
                </button>
            </dialog>
            <noscript>
                @foreach ($slides as $slide)
                    <img src="{{ $slide['url'] }}" alt="{{ $slide['label'] }}" class="mt-3 w-full rounded-2xl">
                @endforeach
            </noscript>
        </div>
    @endif
</div>

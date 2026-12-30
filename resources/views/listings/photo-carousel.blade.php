@php($photoCount = $listing->photos->count())
<div
    x-data="{
        current: 0,
        target: null,
        total: {{ $photoCount }},
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        show(index) {
            this.current = this.target = (index + this.total) % this.total;
            this.$refs.track.scrollTo({ left: this.current * this.$refs.track.clientWidth, behavior: this.behavior });
        },
        sync() {
            const visible = Math.round(this.$refs.track.scrollLeft / this.$refs.track.clientWidth);
            if (this.target === null || this.target === visible) {
                this.current = visible;
                this.target = null;
            }
        },
        revealThumbnail() {
            const strip = this.$refs.thumbnails;
            const thumbnail = strip?.children[this.current];
            if (thumbnail) {
                strip.scrollTo({ left: thumbnail.offsetLeft - (strip.clientWidth - thumbnail.clientWidth) / 2, behavior: this.behavior });
            }
        },
    }"
    x-init="$watch('current', () => revealThumbnail())"
    role="region"
    aria-roledescription="carousel"
    aria-labelledby="gallery-heading"
    data-photo-carousel
>
    <div class="relative overflow-hidden rounded-3xl border border-[#e7e2d7] bg-white">
        <div
            x-ref="track"
            x-on:scroll.debounce.100ms="sync()"
            x-on:pointerdown="target = null"
            x-on:wheel.passive="target = null"
            x-on:keydown.left.prevent="show(current - 1)"
            x-on:keydown.right.prevent="show(current + 1)"
            tabindex="0"
            aria-label="{{ __('Listing photos') }}"
            class="flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain [scrollbar-width:none] [&::-webkit-scrollbar]:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#c57d2a]"
        >
            @foreach ($listing->photos as $photo)
                <div role="group" aria-roledescription="slide" aria-label="{{ __('Photo :number of :total', ['number' => $loop->iteration, 'total' => $photoCount]) }}" class="aspect-[4/3] w-full shrink-0 snap-center snap-always sm:aspect-[2/1]">
                    <img src="{{ $photo->url() }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" alt="{{ $photo->alt_text ?? $listing->title }}" class="h-full w-full object-contain">
                </div>
            @endforeach
        </div>

        @if ($photoCount > 1)
            <button type="button" x-on:click="show(current - 1)" aria-label="{{ __('Previous photo') }}" class="absolute left-3 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-[#123f42]/85 text-white shadow hover:bg-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg>
            </button>
            <button type="button" x-on:click="show(current + 1)" aria-label="{{ __('Next photo') }}" class="absolute right-3 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-[#123f42]/85 text-white shadow hover:bg-[#123f42] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7" /></svg>
            </button>
            <p class="absolute bottom-3 right-3 rounded-full bg-[#123f42]/85 px-3 py-1 text-xs font-semibold text-white" aria-hidden="true"><span x-text="current + 1">1</span> / {{ $photoCount }}</p>
        @endif
    </div>

    @if ($photoCount > 1)
        <div x-ref="thumbnails" class="relative mt-3 flex gap-2 overflow-x-auto p-1">
            @foreach ($listing->photos as $photo)
                <button
                    type="button"
                    x-on:click="show({{ $loop->index }})"
                    x-bind:aria-current="current === {{ $loop->index }} ? 'true' : 'false'"
                    aria-current="{{ $loop->first ? 'true' : 'false' }}"
                    aria-label="{{ __('Show photo :number', ['number' => $loop->iteration]) }}"
                    class="h-16 w-20 shrink-0 overflow-hidden rounded-xl bg-white opacity-60 transition hover:opacity-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a] aria-[current=true]:opacity-100 aria-[current=true]:ring-2 aria-[current=true]:ring-[#123f42]"
                >
                    <img src="{{ $photo->thumbnailUrl() }}" loading="lazy" alt="" class="h-full w-full object-cover">
                </button>
            @endforeach
        </div>
    @endif
</div>

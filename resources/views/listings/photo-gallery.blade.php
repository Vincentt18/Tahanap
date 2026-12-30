@php($photoCount = $listing->photos->count())
@php($slides = $listing->photos->values()->map(fn ($photo, $index) => [
    'url' => $photo->url(),
    'label' => __('Photo :number of :total', ['number' => $index + 1, 'total' => $photoCount]),
]))
<div x-data="photoGallery({{ Js::from($slides) }})" data-photo-gallery>
    <div
        role="group"
        aria-label="{{ __('Listing photos') }}"
        class="photo-strip relative flex aspect-[4/3] overflow-x-auto rounded-2xl sm:grid sm:aspect-[2/1] sm:gap-2 sm:overflow-hidden {{ $photoCount > 1 ? 'sm:grid-rows-2' : '' }} {{ match (true) { $photoCount === 1 => 'sm:grid-cols-1', $photoCount === 2 => 'sm:grid-cols-2', $photoCount === 3 => 'sm:grid-cols-3', default => 'sm:grid-cols-4' } }}"
    >
        @foreach ($listing->photos as $photo)
            <button
                type="button"
                x-on:click="showFull({{ $loop->index }})"
                aria-label="{{ __('View full photo') }}: {{ $slides[$loop->index]['label'] }}"
                class="group relative h-full w-full shrink-0 overflow-hidden bg-brand-soft focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-gold sm:min-h-0 sm:min-w-0 sm:shrink {{ match (true) {
                    $photoCount === 1 => '',
                    $loop->index === 0 && $photoCount === 2 => 'sm:row-span-2',
                    $loop->index === 0 => 'sm:col-span-2 sm:row-span-2',
                    $loop->index === 1 && $photoCount === 2 => 'sm:row-span-2',
                    $loop->index === 1 && $photoCount === 4 => 'sm:col-span-2',
                    $loop->index > 4 => 'sm:hidden',
                    default => '',
                } }}"
            >
                <img src="{{ $photo->url() }}" @if ($loop->index > 0) loading="lazy" @endif alt="{{ $photo->alt_text ?? $listing->title }}" class="absolute inset-0 h-full w-full transition-opacity group-hover:opacity-90 {{ $photoCount === 1 ? 'object-contain' : 'object-cover' }}">
                <span class="absolute bottom-3 right-3 rounded-full bg-ink/70 px-3 py-1 text-xs font-semibold text-white sm:hidden">{{ $loop->iteration }} / {{ $photoCount }}</span>
                @if ($loop->index === 4 && $photoCount > 5)
                    <span class="absolute inset-0 hidden place-items-center bg-ink/60 text-lg font-bold text-white sm:grid">{{ __('+:count photos', ['count' => $photoCount - 5]) }}</span>
                @endif
            </button>
        @endforeach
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
        class="fixed inset-0 m-0 h-dvh max-h-none w-screen max-w-none items-center justify-center bg-transparent px-3 py-20 backdrop:bg-ink/95 open:flex sm:px-20"
    >
        <template x-if="isFull">
            <img x-bind:src="slides[open].url" x-bind:alt="slides[open].label" class="max-h-full max-w-full rounded-xl bg-white object-contain">
        </template>
        <p class="absolute left-4 top-6 text-sm font-semibold text-white" aria-live="polite" x-text="slides[open].label"></p>
        <button type="button" autofocus x-on:click="$refs.fullPhoto.close()" aria-label="{{ __('Close') }}" class="absolute right-4 top-4 grid h-11 w-11 place-items-center rounded-xl bg-brand text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"><x-icon name="close" /></button>
        @if ($photoCount > 1)
            <button type="button" x-on:click="step(-1)" aria-label="{{ __('Previous photo') }}" class="absolute bottom-4 left-4 grid h-11 w-11 place-items-center rounded-xl bg-brand text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2"><x-icon name="arrow-left" /></button>
            <button type="button" x-on:click="step(1)" aria-label="{{ __('Next photo') }}" class="absolute bottom-4 right-4 grid h-11 w-11 place-items-center rounded-xl bg-brand text-white transition-opacity hover:opacity-85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2"><x-icon name="arrow-right" /></button>
        @endif
    </dialog>
</div>

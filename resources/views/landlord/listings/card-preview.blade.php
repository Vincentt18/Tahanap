@php
    $savedPhoto = $listing?->coverPhoto?->thumbnailUrl();
    $savedRent = $listing?->rooms->min('monthly_rent');
@endphp
<aside x-cloak x-show="isReady" class="hidden lg:sticky lg:top-4 lg:block" aria-label="{{ __('Preview of your listing card') }}">
    <p class="mb-3 text-sm font-semibold text-muted">{{ __('How tenants will see it') }}</p>
    <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-sm" data-card-preview>
        <img x-show="preview.photoUrl || @js($savedPhoto !== null)" x-bind:src="preview.photoUrl || @js($savedPhoto) || null" alt="" class="aspect-[4/3] w-full object-cover">
        @unless ($savedPhoto)
            <div x-show="! preview.photoUrl" class="flex aspect-[4/3] flex-col items-center justify-center gap-2 bg-brand-soft text-sm font-semibold text-body">
                <x-icon name="camera" class="h-8 w-8" />
                {{ __('No photos yet') }}
            </div>
        @endunless
        <div class="p-4">
            @if ($savedRent !== null)
                <p class="text-xl font-bold text-brand">₱{{ number_format($savedRent) }}<span class="text-sm font-medium text-muted"> / {{ __('month') }}</span></p>
            @else
                <p class="text-sm text-muted">{{ __('The rent appears after you add a room.') }}</p>
            @endif
            <p class="mt-1 break-words font-bold leading-snug text-brand" x-text="preview.title || @js(__('Listing name'))"></p>
            <p class="mt-0.5 break-words text-sm text-muted" x-text="preview.neighborhood || @js(__('Neighborhood'))"></p>
        </div>
    </div>
</aside>

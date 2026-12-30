<article class="mt-3 flex gap-4 rounded-2xl border border-line bg-white p-4">
    <x-listing-thumbnail :photo="$inquiry->listing->coverPhoto" class="h-16 w-16 sm:h-20 sm:w-24" />
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-start justify-between gap-2">
            @if ($inquiry->listing->isPublished())
                <a href="{{ route('listings.show', $inquiry->listing->slug) }}" class="font-semibold text-brand underline decoration-gold underline-offset-2">{{ $inquiry->listing->title }}</a>
            @else
                <p class="font-semibold text-brand">{{ $inquiry->listing->title }}</p>
            @endif
            @if ($inquiry->has_new_reply)
                <span class="rounded-full bg-gold-dark px-3 py-1 text-xs font-semibold text-white">{{ __('New reply') }}</span>
            @endif
        </div>
        @unless ($inquiry->listing->isPublished())
            <p class="mt-1 text-xs text-danger">{{ __('This listing is not public right now.') }}</p>
        @endunless
        <p class="mt-1 text-sm text-muted">{{ __('Status: :status', ['status' => __(ucfirst($inquiry->status))]) }} · {{ $inquiry->created_at->format('M j, Y') }}</p>
        <p class="mt-2 line-clamp-2 break-words text-sm leading-6 text-body">{{ $inquiry->message }}</p>
        <a href="{{ route('inquiries.show', $inquiry) }}" class="link mt-2 inline-block">{{ trans_choice('View conversation (:count reply)|View conversation (:count replies)', $inquiry->replies_count) }}</a>
    </div>
</article>

<article class="mt-3 rounded-2xl border border-[#e7e2d7] bg-[#fffefa] p-4">
    <div class="flex flex-wrap items-start justify-between gap-2">
        @if ($inquiry->listing->isPublished())
            <a href="{{ route('listings.show', $inquiry->listing->slug) }}" class="font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ $inquiry->listing->title }}</a>
        @else
            <p class="font-semibold text-[#123f42]">{{ $inquiry->listing->title }}</p>
        @endif
        @if ($inquiry->has_new_reply)
            <span class="rounded-full bg-[#c57d2a] px-3 py-1 text-xs font-semibold text-white">{{ __('New reply') }}</span>
        @endif
    </div>
    @unless ($inquiry->listing->isPublished())
        <p class="mt-1 text-xs text-[#8b3c2c]">{{ __('This listing is not public right now.') }}</p>
    @endunless
    <p class="mt-1 text-sm text-[#52676a]">{{ __('Status: :status', ['status' => __(ucfirst($inquiry->status))]) }} · {{ $inquiry->created_at->format('M j, Y') }}</p>
    <p class="mt-2 break-words text-sm leading-6 text-[#40575a]">{{ $inquiry->message }}</p>
    <a href="{{ route('inquiries.show', $inquiry) }}" class="mt-2 inline-block text-sm font-semibold text-[#123f42] underline decoration-[#c57d2a] underline-offset-2">{{ trans_choice('View conversation (:count reply)|View conversation (:count replies)', $inquiry->replies_count) }}</a>
</article>

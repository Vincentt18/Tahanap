@php($replyErrors = $errors->getBag('reviewReply'.$review->id))
@if ($review->landlord_reply !== null)
    <div class="mt-3 rounded-xl border-l-4 border-gold bg-cream p-3">
        <p class="text-sm font-semibold text-brand">{{ __('Reply from the landlord') }} · <span class="font-normal text-muted">{{ $review->landlord_replied_at->format('M j, Y') }}</span></p>
        <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-body">{{ $review->landlord_reply }}</p>
    </div>
@endif
@if ($canReply)
    <details class="mt-3" @if ($replyErrors->any()) open @endif>
        <summary class="link w-fit cursor-pointer">{{ $review->landlord_reply === null ? __('Reply to this review') : __('Edit your reply') }}</summary>
        <form method="POST" action="{{ route('reviews.reply.update', $review) }}" class="mt-2">
            @csrf
            @method('PUT')
            <label for="landlord-reply-{{ $review->id }}" class="block text-sm font-semibold text-brand">{{ __('Your reply') }}</label>
            <textarea id="landlord-reply-{{ $review->id }}" name="landlord_reply" rows="3" maxlength="1000" required class="mt-1 block w-full rounded-xl border-field text-sm focus:border-brand focus:ring-brand">{{ $replyErrors->any() ? old('landlord_reply') : $review->landlord_reply }}</textarea>
            <x-input-error :messages="$replyErrors->get('landlord_reply')" class="mt-1" />
            <p class="mt-2 text-xs text-muted">{{ __('Everyone can read your reply. Do not share private details.') }}</p>
            <button type="submit" class="btn btn-main mt-3">{{ __('Post reply') }}</button>
        </form>
    </details>
@endif
@if ($review->landlord_reply !== null && ($canReply || auth()->user()?->role === 'admin'))
    <form method="POST" action="{{ route('reviews.reply.destroy', $review) }}" class="mt-2">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-sm font-semibold text-danger underline underline-offset-2">{{ __('Remove reply') }}</button>
    </form>
@endif

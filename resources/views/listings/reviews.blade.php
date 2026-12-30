<section id="reviews" class="border-t border-[#e7e2d7] pt-7" aria-labelledby="reviews-heading">
    <h2 id="reviews-heading" class="text-xl font-bold text-[#123f42]">{{ __('Reviews') }}</h2>
    @if ($listing->reviews_count > 0)
        <x-rating :average="$listing->reviews_avg_rating" :count="$listing->reviews_count" class="mt-1 block" />
    @endif

    @if ($visitToAnswer && ! $canReview)
        <x-visit-attendance :visit-request="$visitToAnswer" class="mt-4 border border-[#e7e2d7]" />
        <x-input-error :messages="$errors->get('attended')" class="mt-1" />
    @endif

    @if ($canReview)
        <form method="POST" action="{{ route('tenant.reviews.store', $listing) }}" class="mt-4 rounded-3xl border border-[#e7e2d7] bg-white p-5">
            @csrf
            <h3 class="font-bold text-[#123f42]">{{ $ownReview ? __('Update your review') : __('Review your visit') }}</h3>
            <label for="review-rating" class="mt-3 block text-sm font-semibold text-[#123f42]">{{ __('Rating') }}</label>
            <select id="review-rating" name="review_rating" required class="mt-1 rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">
                @foreach ([5 => '5 – Excellent', 4 => '4 – Good', 3 => '3 – Okay', 2 => '2 – Poor', 1 => '1 – Very poor'] as $value => $label)
                    <option value="{{ $value }}" @selected((int) old('review_rating', $ownReview?->rating ?? 5) === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('review_rating')" class="mt-1" />
            <label for="review-comment" class="mt-3 block text-sm font-semibold text-[#123f42]">{{ __('Comment (optional)') }}</label>
            <textarea id="review-comment" name="review_comment" rows="3" maxlength="1000" class="mt-1 block w-full rounded-xl border-[#d6d2c8] text-sm focus:border-[#123f42] focus:ring-[#123f42]">{{ old('review_comment', $ownReview?->comment) }}</textarea>
            <x-input-error :messages="$errors->get('review_comment')" class="mt-1" />
            <p class="mt-2 text-xs text-[#52676a]">{{ __('Your first name and review will be public.') }}</p>
            <button type="submit" class="mt-3 rounded-xl bg-[#123f42] px-4 py-2.5 text-sm font-semibold text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#c57d2a]">{{ __('Save review') }}</button>
        </form>
    @endif

    @if ($ownReview)
        <form method="POST" action="{{ route('tenant.reviews.destroy', $listing) }}" class="mt-3">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-semibold text-[#8b3c2c] underline underline-offset-2">{{ __('Remove your review') }}</button>
        </form>
    @endif

    <div class="mt-4 space-y-3">
        @forelse ($reviews as $review)
            <article class="rounded-2xl border border-[#e7e2d7] bg-white p-4">
                <p class="text-sm font-semibold text-[#123f42]">{{ \Illuminate\Support\Str::before($review->author->name, ' ') }} · <span aria-hidden="true">★</span> {{ __(':rating out of 5', ['rating' => $review->rating]) }}</p>
                <p class="mt-1 text-xs text-[#52676a]">{{ __('Visited this place') }} · {{ $review->updated_at->format('M j, Y') }}</p>
                @if ($review->comment)
                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-6 text-[#40575a]">{{ $review->comment }}</p>
                @endif
                @include('listings.review-reply')
                @if (auth()->user()?->role === 'admin')
                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-[#8b3c2c] underline underline-offset-2">{{ __('Delete review') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="rounded-2xl bg-white p-4 text-sm text-[#52676a]">{{ __('No reviews yet. Tenants can review a place after a confirmed visit.') }}</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $reviews->links() }}</div>
</section>

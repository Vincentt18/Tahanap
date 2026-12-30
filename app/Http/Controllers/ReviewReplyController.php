<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewReplyRequest;
use App\Models\Review;
use App\Notifications\ReviewReplied;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ReviewReplyController extends Controller
{
    public function update(StoreReviewReplyRequest $request, Review $review): RedirectResponse
    {
        $isFirstReply = $review->landlord_reply === null;
        $review->setLandlordReply($request->validated('landlord_reply'));

        if ($isFirstReply && ! $review->author->isSuspended()) {
            $review->author->notify(new ReviewReplied($review));
        }

        return back()->withFragment('reviews')->with('status', 'Your reply is public.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        Gate::authorize('removeReply', $review);
        $review->setLandlordReply(null);

        return back()->withFragment('reviews')->with('status', 'Reply removed.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewReplyRequest;
use App\Models\AdminAction;
use App\Models\Review;
use App\Notifications\ReviewReplied;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function destroy(Request $request, Review $review): RedirectResponse
    {
        Gate::authorize('removeReply', $review);

        DB::transaction(function () use ($request, $review): void {
            if ($request->user()->role === 'admin' && $review->landlord_reply !== null) {
                AdminAction::record($request->user(), 'review_reply_deleted', $review->listing->title, $review->landlord_reply);
            }

            $review->setLandlordReply(null);
        });

        return back()->withFragment('reviews')->with('status', 'Reply removed.');
    }
}

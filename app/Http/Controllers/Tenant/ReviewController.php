<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'approved', 404);

        $listing->reviews()->updateOrCreate(
            ['user_id' => $request->user()->getKey()],
            [
                'rating' => $request->integer('review_rating'),
                'comment' => $request->validated('review_comment'),
            ],
        );

        return redirect()
            ->route('listings.show', $listing->slug)
            ->with('status', 'Your review was saved.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $listing->reviews()->whereBelongsTo($request->user(), 'author')->delete();

        return back()->with('status', 'Your review was removed.');
    }
}

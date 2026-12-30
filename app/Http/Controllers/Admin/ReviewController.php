<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function destroy(Request $request, Review $review): RedirectResponse
    {
        DB::transaction(function () use ($request, $review): void {
            AdminAction::record($request->user(), 'review_deleted', $review->listing->title, $review->historyDetails());
            $review->delete();
        });

        return back()->with('status', 'Review removed.');
    }
}

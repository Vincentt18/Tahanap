<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingReportRequest;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;

class ListingReportController extends Controller
{
    public function store(StoreListingReportRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'approved', 404);

        $listing->reports()->updateOrCreate(
            ['user_id' => $request->user()->getKey()],
            [
                'reason' => $request->validated('report_reason'),
                'details' => $request->validated('report_details'),
                'status' => 'open',
            ],
        );

        return redirect()
            ->route('listings.show', $listing->slug)
            ->with('status', 'Thank you. An admin will review your report.');
    }
}

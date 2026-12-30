<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVisitRequest;
use App\Models\Listing;
use App\Notifications\NewVisitRequestReceived;
use Illuminate\Http\RedirectResponse;

class VisitRequestController extends Controller
{
    public function store(StoreVisitRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'approved', 404);

        $validated = $request->validated();
        $visitRequest = $request->user()->visitRequests()->create([
            'listing_id' => $listing->getKey(),
            'room_id' => $validated['visit_room_id'] ?? null,
            'requested_at' => $validated['requested_at'],
            'message' => $validated['visit_message'] ?? null,
            'status' => 'pending',
            'consent_at' => now(),
        ]);

        $listing->landlord->notify(new NewVisitRequestReceived($visitRequest));

        return back()->with('status', 'Your visit request was sent to the landlord.');
    }
}

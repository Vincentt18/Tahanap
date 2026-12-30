<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInquiryRequest;
use App\Models\Listing;
use App\Notifications\NewInquiryReceived;
use Illuminate\Http\RedirectResponse;

class InquiryController extends Controller
{
    public function store(StoreInquiryRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'approved', 404);

        $validated = $request->validated();
        $inquiry = $request->user()->inquiries()->create([
            'listing_id' => $listing->getKey(),
            'room_id' => $validated['inquiry_room_id'] ?? null,
            'message' => $validated['inquiry_message'],
            'status' => 'new',
            'consent_at' => now(),
        ]);

        $listing->landlord->notify(new NewInquiryReceived($inquiry));

        return back()->with('status', 'Your inquiry was sent to the landlord.');
    }
}

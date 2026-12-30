<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInquiryRequest;
use App\Models\Listing;
use App\Notifications\NewInquiryReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function index(Request $request): View
    {
        return view('tenant.inquiries.index', [
            'inquiries' => $request->user()->inquiries()
                ->with(['listing:id,user_id,title,slug,status,paused_at', 'listing.landlord:id,role,suspended_at', 'listing.coverPhoto'])
                ->withCount('replies')
                ->newRepliesFirstForTenant()
                ->paginate(10),
        ]);
    }

    public function store(StoreInquiryRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->isPublished(), 404);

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

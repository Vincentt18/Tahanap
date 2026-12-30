<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectListingRequest;
use App\Models\Listing;
use App\Notifications\ListingReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ListingApprovalController extends Controller
{
    public function index(): View
    {
        return view('admin.listings.index', [
            'listings' => Listing::query()
                ->where('status', 'pending')
                ->with(['landlord:id,name,email', 'rooms', 'photos'])
                ->latest()
                ->paginate(10),
        ]);
    }

    public function approve(Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'pending', 409, 'Only pending listings can be approved.');
        abort_if($listing->rooms()->doesntExist(), 409, 'A listing must have at least one room before approval.');

        $listing->update([
            'status' => 'approved',
            'approved_at' => now(),
            'availability_confirmed_at' => now(),
            'availability_reminded_at' => null,
            'paused_at' => null,
            'rejection_reason' => null,
        ]);
        $listing->landlord->notify(new ListingReviewed($listing, 'approved'));

        return redirect()
            ->route('admin.listings.index')
            ->with('status', 'Listing approved and ready to publish.');
    }

    public function reject(RejectListingRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'pending', 409, 'Only pending listings can be rejected.');

        $reason = $request->validated('rejection_reason');
        $listing->reject($reason);
        $listing->landlord->notify(new ListingReviewed($listing, 'rejected', $reason));

        return redirect()
            ->route('admin.listings.index')
            ->with('status', 'Listing rejected with feedback for the landlord.');
    }
}

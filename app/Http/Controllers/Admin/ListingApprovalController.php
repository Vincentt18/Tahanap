<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectListingRequest;
use App\Models\AdminAction;
use App\Models\Listing;
use App\Notifications\ListingReviewed;
use App\Services\ListingWarnings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ListingApprovalController extends Controller
{
    /**
     * Shows the queue next to one listing: the chosen one, or the first in the list.
     */
    public function index(Request $request, ListingWarnings $listingWarnings): View
    {
        $listings = Listing::query()
            ->awaitingReview()
            ->with(['landlord:id,name', 'coverPhoto'])
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();
        $chosenListing = Listing::query()->awaitingReview()->find($request->integer('listing'));
        $selectedListing = $chosenListing ?? $listings->first();
        $selectedListing?->load(['landlord:id,name,email', 'rooms', 'photos']);

        return view('admin.listings.index', [
            'listings' => $listings,
            'hasChosenListing' => $chosenListing !== null,
            'selectedListing' => $selectedListing,
            'check' => $selectedListing === null ? null : $listingWarnings->for($selectedListing),
        ]);
    }

    public function approve(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'pending', 409, 'Only pending listings can be approved.');
        abort_unless($listing->landlord->role === 'landlord', 409, 'This account is no longer a landlord.');
        abort_if($listing->rooms()->doesntExist(), 409, 'A listing must have at least one room before approval.');

        DB::transaction(function () use ($request, $listing): void {
            $listing->update([
                'status' => 'approved',
                'approved_at' => now(),
                'availability_confirmed_at' => now(),
                'availability_reminded_at' => null,
                'paused_at' => null,
                'rejection_reason' => null,
            ]);
            AdminAction::record($request->user(), 'listing_approved', $listing->title);
            $listing->landlord->notify(new ListingReviewed($listing, 'approved'));
        });

        return redirect()
            ->route('admin.listings.index')
            ->with('status', 'Listing approved and ready to publish.');
    }

    public function reject(RejectListingRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'pending', 409, 'Only pending listings can be rejected.');

        $reason = $request->validated('rejection_reason');

        DB::transaction(function () use ($request, $listing, $reason): void {
            $listing->reject($reason);
            AdminAction::record($request->user(), 'listing_rejected', $listing->title, $reason);
            $listing->landlord->notify(new ListingReviewed($listing, 'rejected', $reason));
        });

        return redirect()
            ->route('admin.listings.index')
            ->with('status', 'Listing rejected with feedback for the landlord.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RejectListingRequest;
use App\Models\Listing;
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
            'rejection_reason' => null,
        ]);

        return redirect()
            ->route('admin.listings.index')
            ->with('status', 'Listing approved and ready to publish.');
    }

    public function reject(RejectListingRequest $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'pending', 409, 'Only pending listings can be rejected.');

        $listing->update([
            'status' => 'rejected',
            'approved_at' => null,
            'rejection_reason' => $request->validated('rejection_reason'),
        ]);

        return redirect()
            ->route('admin.listings.index')
            ->with('status', 'Listing rejected with feedback for the landlord.');
    }
}

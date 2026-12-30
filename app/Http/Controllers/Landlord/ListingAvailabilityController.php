<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ListingAvailabilityController extends Controller
{
    public function __invoke(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);
        abort_unless($listing->status === 'approved', 409, __('Only approved listings can be shown or hidden.'));

        $isAvailable = (bool) $request->validate(['is_available' => ['required', 'boolean']])['is_available'];
        $listing->answerAvailability($isAvailable);

        return back(fallback: route('landlord.listings.index'))->with(
            'status',
            $isAvailable ? 'Thank you. Tenants can see this listing.' : 'Listing hidden. You can show it again at any time.',
        );
    }
}

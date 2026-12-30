<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingMapLocation;
use Illuminate\View\View;

class PublicListingController extends Controller
{
    public function show(Listing $listing, ListingMapLocation $listingMapLocation): View
    {
        abort_unless($listing->status === 'approved', 404);

        $listing->load([
            'photos' => fn ($query) => $query->where('kind', 'image'),
            'tourPhoto',
            'rooms' => fn ($query) => $query->orderBy('monthly_rent'),
            'amenities',
        ]);

        $canSeeContactDetails = auth()->user()?->hasVerifiedEmail() ?? false;
        $mapLocation = $listingMapLocation->coordinates($listing, $canSeeContactDetails);
        $mapLocation['address'] = $canSeeContactDetails ? $listing->address : null;

        if ($canSeeContactDetails) {
            $listing->load('landlord:id,name,phone');

            if (auth()->user()->role === 'tenant') {
                $listing->setAttribute(
                    'is_favorited',
                    auth()->user()->favoriteListings()->whereKey($listing->getKey())->exists(),
                );
            }
        }

        return view('listings.show', compact('listing', 'mapLocation', 'canSeeContactDetails'));
    }
}

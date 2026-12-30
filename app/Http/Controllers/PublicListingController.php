<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\ListingMapLocation;
use App\Services\ListingStatistics;
use App\Services\VisitSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PublicListingController extends Controller
{
    public function __construct(private ListingStatistics $listingStatistics) {}

    public function show(Request $request, Listing $listing, ListingMapLocation $listingMapLocation, VisitSchedule $visitSchedule): View
    {
        $user = $request->user();
        $isPreview = ! $listing->isPublished();
        abort_if($isPreview && Gate::denies('view', $listing), 404);

        $listing->load([
            'photos' => fn ($query) => $query->where('kind', 'image'),
            'tourPhoto',
            'rooms' => fn ($query) => $query->orderBy('monthly_rent'),
            'amenities',
            'landlord:id,name,phone,role,landlord_verified_at,suspended_at',
        ])->loadCount('reviews')->loadAvg('reviews', 'rating');

        $canSeeContactDetails = $user?->hasVerifiedEmail() ?? false;
        $mapLocation = $listingMapLocation->coordinates($listing, $canSeeContactDetails);
        $mapLocation['address'] = $canSeeContactDetails ? $listing->address : null;

        if ($user?->role === 'tenant') {
            $listing->setAttribute(
                'is_favorited',
                $user->favoriteListings()->whereKey($listing->getKey())->exists(),
            );
        }

        if (! $isPreview && ! Gate::check('view', $listing)) {
            $this->countView($request, $listing);
        }

        return view('listings.show', [
            'listing' => $listing,
            'mapLocation' => $mapLocation,
            'canSeeContactDetails' => $canSeeContactDetails,
            'isPreview' => $isPreview,
            'visitSlots' => $user?->role === 'tenant' && $canSeeContactDetails ? $visitSchedule->openSlots($listing) : null,
            'reviews' => $listing->reviews()->with('author:id,name')->latest('id')->paginate(5, ['*'], 'reviews_page'),
            'canReview' => $canSeeContactDetails && ! $isPreview && $user->hasVisited($listing),
            'visitToAnswer' => $user?->role === 'tenant' && ! $isPreview
                ? $user->visitRequests()->whereBelongsTo($listing)->where('status', 'confirmed')->where('requested_at', '<=', now())->latest('requested_at')->first()
                : null,
            'ownReview' => $user ? $listing->reviews()->whereBelongsTo($user, 'author')->first() : null,
            'canReply' => Gate::check('update', $listing),
            'canReport' => $canSeeContactDetails && ! $isPreview && ! Gate::check('view', $listing),
        ]);
    }

    /**
     * Count one view per listing for each visitor session.
     */
    private function countView(Request $request, Listing $listing): void
    {
        $viewedIds = $request->session()->get('viewed_listing_ids', []);

        if (in_array($listing->getKey(), $viewedIds, true)) {
            return;
        }

        $this->listingStatistics->recordView($listing);
        $request->session()->put('viewed_listing_ids', array_slice([...$viewedIds, $listing->getKey()], -200));
    }
}

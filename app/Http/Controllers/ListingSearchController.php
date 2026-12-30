<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListingSearchRequest;
use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Services\ListingMapLocation;
use App\Services\ListingSearch;
use App\Services\WalkingTimeEstimator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ListingSearchController extends Controller
{
    public function __invoke(
        ListingSearchRequest $request,
        ListingSearch $listingSearch,
        WalkingTimeEstimator $walkingTimeEstimator,
        ListingMapLocation $listingMapLocation,
    ): View {
        $filters = $listingSearch->withDefaults($request->validated());
        $referencePoint = isset($filters['reference_point_id'])
            ? ReferencePoint::query()->where('is_active', true)->findOrFail($filters['reference_point_id'])
            : null;

        $canSeeExactLocation = auth()->user()?->hasVerifiedEmail() ?? false;
        $query = $listingSearch->query($filters, $referencePoint, $canSeeExactLocation);

        if (auth()->user()?->role === 'tenant') {
            $tenantId = auth()->id();
            $query->withExists([
                'favorites as is_favorited' => fn (Builder $favoriteQuery) => $favoriteQuery->where('user_id', $tenantId),
            ]);
        }

        $listings = $query->paginate(12)->withQueryString();
        if ($referencePoint !== null) {
            $listings->getCollection()->each(function (Listing $listing) use ($referencePoint, $walkingTimeEstimator): void {
                $hasRoute = $listing->walking_route_meters !== null;
                $listing->setAttribute('has_walking_route', $hasRoute);
                $listing->setAttribute(
                    'walking_minutes',
                    $hasRoute ? $walkingTimeEstimator->minutesForMeters((float) $listing->walking_route_meters) : $walkingTimeEstimator->estimateWalkingMinutes(
                        (float) $referencePoint->latitude,
                        (float) $referencePoint->longitude,
                        (float) $listing->latitude,
                        (float) $listing->longitude,
                    ),
                );
            });
        }

        $mapListings = $listings->getCollection()
            ->map(function (Listing $listing) use ($listingMapLocation, $canSeeExactLocation): array {
                return [
                    'id' => $listing->getKey(),
                    ...$listingMapLocation->coordinates($listing, $canSeeExactLocation),
                    'title' => $listing->title,
                    'neighborhood' => $listing->neighborhood,
                    'url' => route('listings.show', $listing->slug),
                    'minimum_rent' => (int) $listing->minimum_rent,
                ];
            })
            ->values();

        return view('listings.search', [
            'listings' => $listings,
            'filters' => $filters,
            'filterTags' => $listingSearch->activeFilterTags($filters, $referencePoint),
            'mapListings' => $mapListings,
            'canSeeExactLocation' => $canSeeExactLocation,
            'referencePoint' => $referencePoint,
            'referencePoints' => ReferencePoint::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Services\WalkingTimeEstimator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    private const int MAX_SCHOOLS = 8;

    private const int NEARBY_MINUTES = 20;

    public function __invoke(WalkingTimeEstimator $walkingTimeEstimator): View
    {
        $tenantId = auth()->user()?->role === 'tenant' ? auth()->id() : null;
        $featuredListings = Listing::query()
            ->published()
            ->where('is_featured', true)
            ->whereHas('rooms', fn (Builder $query) => $query->available())
            ->with([
                'cardPhotos',
                'rooms' => fn ($query) => $query->available()->orderBy('monthly_rent'),
                'landlord:id,role,landlord_verified_at',
            ])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->latest('approved_at')
            ->limit(Listing::MAX_FEATURED);

        if ($tenantId !== null) {
            $featuredListings->withExists([
                'favorites as is_favorited' => fn (Builder $query) => $query->where('user_id', $tenantId),
            ]);
        }

        return view('home', [
            'featuredListings' => $featuredListings->get(),
            'referencePoints' => ReferencePoint::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
            'schools' => ReferencePoint::query()
                ->where('is_active', true)
                ->where('type', 'college')
                ->withCount(['walkingRoutes as nearby_listing_count' => fn (Builder $query) => $query
                    ->published()
                    ->where('walking_routes.meters', '<=', $walkingTimeEstimator->metersForMinutes(self::NEARBY_MINUTES))])
                ->orderByDesc('nearby_listing_count')
                ->orderBy('name')
                ->limit(self::MAX_SCHOOLS)
                ->get(),
        ]);
    }
}

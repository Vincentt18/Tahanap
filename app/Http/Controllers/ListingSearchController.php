<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListingSearchRequest;
use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Services\ListingMapLocation;
use App\Services\WalkingTimeEstimator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\View\View;

class ListingSearchController extends Controller
{
    public function __invoke(
        ListingSearchRequest $request,
        WalkingTimeEstimator $walkingTimeEstimator,
        ListingMapLocation $listingMapLocation,
    ): View {
        $filters = array_merge([
            'availability' => 'available',
            'sort' => 'newest',
            'utilities' => [],
        ], $request->validated());
        $referencePoint = isset($filters['reference_point_id'])
            ? ReferencePoint::query()->where('is_active', true)->findOrFail($filters['reference_point_id'])
            : null;

        $query = Listing::query()
            ->select('listings.*')
            ->where('status', 'approved')
            ->whereHas('rooms', fn (Builder $roomQuery) => $this->applyRoomFilters($roomQuery, $filters))
            ->with([
                'photos' => fn ($photoQuery) => $photoQuery->where('is_cover', true),
                'rooms' => fn (Relation $roomRelation) => $this->applyRoomFilters($roomRelation->getQuery(), $filters),
                'amenities',
            ])
            ->withMin([
                'rooms as minimum_rent' => fn (Builder $roomQuery) => $this->applyRoomFilters($roomQuery, $filters),
            ], 'monthly_rent');

        if (auth()->user()?->role === 'tenant') {
            $tenantId = auth()->id();
            $query->withExists([
                'favorites as is_favorited' => fn (Builder $favoriteQuery) => $favoriteQuery->where('user_id', $tenantId),
            ]);
        }

        if (isset($filters['q']) && trim($filters['q']) !== '') {
            $term = '%'.trim($filters['q']).'%';
            $query->where(function (Builder $searchQuery) use ($term): void {
                $searchQuery->whereLike('title', $term)
                    ->orWhereLike('neighborhood', $term);
            });
        }

        foreach ($filters['utilities'] as $utility) {
            $query->whereHas('amenities', fn (Builder $amenityQuery) => $amenityQuery->where('slug', $utility));
        }

        if ($referencePoint !== null) {
            $walkingExpression = $walkingTimeEstimator->sqlDistanceSquaredExpression(
                (float) $referencePoint->latitude,
                (float) $referencePoint->longitude,
            );
            $query->selectRaw($walkingExpression['sql'].' as walking_distance_squared', $walkingExpression['bindings']);

            if (isset($filters['walking_minutes'])) {
                $minimumMinutes = (int) $filters['walking_minutes'] === 20;
                $thresholdMinutes = $minimumMinutes ? 19 : (int) $filters['walking_minutes'];
                $thresholdMeters = ($thresholdMinutes * 80) / 1.3;
                $operator = $minimumMinutes ? '>' : '<=';
                $query->whereRaw(
                    '('.$walkingExpression['sql'].") {$operator} CAST(? AS DECIMAL(20, 6))",
                    [...$walkingExpression['bindings'], $thresholdMeters ** 2],
                );
            }
        }

        match ($filters['sort']) {
            'distance' => $query->orderBy('walking_distance_squared')->orderBy('listings.id'),
            'rent' => $query->orderBy('minimum_rent')->orderBy('listings.id'),
            default => $query->latest('listings.created_at')->orderByDesc('listings.id'),
        };

        $listings = $query->paginate(12)->withQueryString();
        if ($referencePoint !== null) {
            $listings->getCollection()->each(function (Listing $listing) use ($referencePoint, $walkingTimeEstimator): void {
                $listing->setAttribute(
                    'approximate_walking_minutes',
                    $walkingTimeEstimator->estimateWalkingMinutes(
                        (float) $referencePoint->latitude,
                        (float) $referencePoint->longitude,
                        (float) $listing->latitude,
                        (float) $listing->longitude,
                    ),
                );
            });
        }

        $canSeeExactLocation = auth()->user()?->hasVerifiedEmail() ?? false;
        $mapListings = $listings->getCollection()
            ->map(function (Listing $listing) use ($listingMapLocation, $canSeeExactLocation): array {
                return [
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
            'mapListings' => $mapListings,
            'canSeeExactLocation' => $canSeeExactLocation,
            'referencePoint' => $referencePoint,
            'referencePoints' => ReferencePoint::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyRoomFilters(Builder $query, array $filters): void
    {
        if (($filters['availability'] ?? 'available') === 'available') {
            $query->where('is_available', true);
        }

        if (isset($filters['min_rent'])) {
            $query->where('monthly_rent', '>=', $filters['min_rent']);
        }

        if (isset($filters['max_rent'])) {
            $query->where('monthly_rent', '<=', $filters['max_rent']);
        }

        if (isset($filters['room_type'])) {
            $query->where('room_type', $filters['room_type']);
        }

        if (isset($filters['gender_policy'])) {
            $query->where('gender_policy', $filters['gender_policy']);
        }

        if (($filters['curfew'] ?? null) === 'none') {
            $query->whereNull('curfew');
        } elseif (isset($filters['curfew'])) {
            $query->where(function (Builder $curfewQuery) use ($filters): void {
                $curfewQuery->whereNull('curfew')
                    ->orWhereTime('curfew', '>=', $filters['curfew']);
            });
        }
    }
}

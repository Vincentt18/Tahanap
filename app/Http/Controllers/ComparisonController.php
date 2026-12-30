<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ComparisonController extends Controller
{
    private const SESSION_KEY = 'comparison_listing_ids';

    private const MAX_LISTINGS = 3;

    public function index(): View
    {
        $listingIds = $this->listingIds();
        $listings = Listing::query()
            ->whereIn('id', $listingIds)
            ->where('status', 'approved')
            ->with([
                'photos' => fn ($query) => $query->where('is_cover', true),
                'rooms' => fn ($query) => $query->orderBy('monthly_rent'),
                'amenities',
                'landlord:id,role,landlord_verified_at',
            ])
            ->withMin('rooms as minimum_rent', 'monthly_rent')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->withMax('rooms as maximum_rent', 'monthly_rent')
            ->get()
            ->sortBy(fn (Listing $listing) => array_search($listing->getKey(), $listingIds, true))
            ->values();

        return view('comparison.index', compact('listings'));
    }

    public function store(Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'approved', 404);

        $listingIds = Listing::query()
            ->whereIn('id', $this->listingIds())
            ->where('status', 'approved')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (! in_array($listing->getKey(), $listingIds, true)) {
            if (count($listingIds) >= self::MAX_LISTINGS) {
                return redirect()
                    ->route('comparison.index')
                    ->withErrors([
                        'comparison' => 'You can compare up to three listings at a time. Remove one before adding another.',
                    ]);
            }

            $listingIds[] = $listing->getKey();
        }

        session()->put(self::SESSION_KEY, $listingIds);

        return redirect()->route('comparison.index')->with('status', 'Your comparison list is updated.');
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        $listingIds = array_values(array_filter(
            $this->listingIds(),
            fn (int $listingId): bool => $listingId !== $listing->getKey(),
        ));

        session()->put(self::SESSION_KEY, $listingIds);

        return redirect()->route('comparison.index')->with('status', 'Listing removed from comparison.');
    }

    /**
     * @return list<int>
     */
    private function listingIds(): array
    {
        $storedIds = session(self::SESSION_KEY, []);

        if (! is_array($storedIds)) {
            return [];
        }

        return collect($storedIds)
            ->filter(fn ($id): bool => filter_var($id, FILTER_VALIDATE_INT) !== false && (int) $id > 0)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->take(self::MAX_LISTINGS)
            ->values()
            ->all();
    }
}

<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FavoriteController extends Controller
{
    public function index(Request $request): View
    {
        $listings = $request->user()
            ->favoriteListings()
            ->where('listings.status', 'approved')
            ->with([
                'photos' => fn ($query) => $query->where('is_cover', true),
                'rooms' => fn ($query) => $query->where('is_available', true)->orderBy('monthly_rent'),
                'amenities',
                'landlord:id,role,landlord_verified_at',
            ])
            ->withMin('rooms as minimum_rent', 'monthly_rent')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->orderByDesc('favorites.created_at')
            ->paginate(9);

        $listings->getCollection()->each(
            fn (Listing $listing) => $listing->setAttribute('is_favorited', true),
        );

        return view('tenant.favorites.index', compact('listings'));
    }

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'approved', 404);

        $request->user()->favoriteListings()->syncWithoutDetaching([$listing->getKey()]);

        return back()->with('status', 'Saved to your favorites.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        $request->user()->favoriteListings()->detach($listing->getKey());

        return back()->with('status', 'Removed from your favorites.');
    }
}

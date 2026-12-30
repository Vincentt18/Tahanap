<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FeaturedListingController extends Controller
{
    public function index(): View
    {
        return view('admin.listings.featured', [
            'listings' => Listing::query()
                ->published()
                ->with('landlord:id,name')
                ->withExists(['rooms as has_available_room' => fn ($query) => $query->available()])
                ->orderByDesc('is_featured')
                ->orderBy('title')
                ->paginate(20),
        ]);
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->isPublished(), 409, 'Only approved listings can be featured.');

        $isFeatured = $request->boolean('is_featured');

        if ($isFeatured && ! $listing->is_featured) {
            $featuredCount = Listing::query()
                ->published()
                ->where('is_featured', true)
                ->count();

            if ($featuredCount >= Listing::MAX_FEATURED) {
                return back()->withErrors([
                    'is_featured' => __('The home page shows up to :max featured listings. Remove one before adding another.', [
                        'max' => Listing::MAX_FEATURED,
                    ]),
                ]);
            }
        }

        DB::transaction(function () use ($request, $listing, $isFeatured): void {
            $listing->update(['is_featured' => $isFeatured]);

            if ($listing->wasChanged('is_featured')) {
                AdminAction::record($request->user(), $isFeatured ? 'listing_featured' : 'listing_unfeatured', $listing->title);
            }
        });

        return back()->with('status', $isFeatured ? 'Listing added to the home page.' : 'Listing removed from the home page.');
    }
}

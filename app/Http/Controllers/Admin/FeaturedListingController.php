<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeaturedListingController extends Controller
{
    public function index(): View
    {
        return view('admin.listings.featured', [
            'listings' => Listing::query()
                ->where('status', 'approved')
                ->with('landlord:id,name')
                ->withExists(['rooms as has_available_room' => fn ($query) => $query->where('is_available', true)])
                ->orderByDesc('is_featured')
                ->orderBy('title')
                ->paginate(20),
        ]);
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'approved', 409, 'Only approved listings can be featured.');

        $isFeatured = $request->boolean('is_featured');

        if ($isFeatured && ! $listing->is_featured) {
            $featuredCount = Listing::query()
                ->where('status', 'approved')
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

        $listing->update(['is_featured' => $isFeatured]);

        return back()->with('status', $isFeatured ? 'Listing added to the home page.' : 'Listing removed from the home page.');
    }
}

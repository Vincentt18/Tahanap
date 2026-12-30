<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Photo;
use App\Services\ListingPhotoOrder;
use App\Services\ListingPhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PhotoController extends Controller
{
    /**
     * Change the order. The photos were already reviewed, so this goes live right away.
     */
    public function update(Request $request, ListingPhotoOrder $photoOrder, Listing $listing, Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $listing);
        abort_unless($photo->listing_id === $listing->id && $photo->kind === 'image', 404);
        $validated = $request->validate(['move' => ['required', Rule::in(['cover', 'earlier', 'later'])]]);

        $photoOrder->move($listing, $photo, $validated['move']);

        return redirect()
            ->to(route('landlord.listings.edit', $listing).'#listing-photos')
            ->with('status', 'Photo order saved.');
    }

    public function destroy(ListingPhotoStorage $photoStorage, Listing $listing, Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $listing);
        abort_unless($photo->listing_id === $listing->id, 404);
        $wasCover = $photo->is_cover;

        $photoStorage->delete($photo);
        $photo->delete();

        if ($wasCover) {
            $listing->photos()->where('kind', 'image')->first()?->update(['is_cover' => true]);
        }

        $listing->requestReview();

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', 'Photo removed.');
    }
}

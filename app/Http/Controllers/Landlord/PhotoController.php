<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Photo;
use App\Services\ListingPhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PhotoController extends Controller
{
    public function destroy(ListingPhotoStorage $photoStorage, Listing $listing, Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $listing);
        abort_unless($photo->listing_id === $listing->id, 404);
        $wasCover = $photo->is_cover;

        $photoStorage->delete($photo);
        $photo->delete();

        if ($wasCover) {
            $listing->photos()->where('kind', 'image')->oldest('id')->first()?->update(['is_cover' => true]);
        }

        $listing->requestReview();

        return redirect()
            ->route('landlord.listings.edit', $listing)
            ->with('status', 'Photo removed.');
    }
}

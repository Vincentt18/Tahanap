<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Photo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PhotoController extends Controller
{
    public function destroy(Listing $listing, Photo $photo): RedirectResponse
    {
        Gate::authorize('update', $listing);
        abort_unless($photo->listing_id === $listing->id, 404);
        $wasCover = $photo->is_cover;

        if (! Storage::disk('public')->delete($photo->path)) {
            throw new RuntimeException('The listing photo could not be deleted.');
        }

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

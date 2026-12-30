<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Photo;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a listing's photos in the landlord's order. The first photo is always the cover.
 */
class ListingPhotoOrder
{
    /**
     * @param  'cover'|'earlier'|'later'  $move
     */
    public function move(Listing $listing, Photo $photo, string $move): void
    {
        DB::transaction(function () use ($listing, $photo, $move): void {
            Listing::query()->whereKey($listing->getKey())->lockForUpdate()->first();
            $photos = $listing->cardPhotos()->limit(Listing::MAX_PHOTOS)->get();
            $from = $photos->search(fn (Photo $other): bool => $other->is($photo));

            if ($from === false) {
                return;
            }

            $to = match ($move) {
                'cover' => 0,
                'earlier' => max(0, $from - 1),
                'later' => min($photos->count() - 1, $from + 1),
            };
            $ordered = $photos->values()->all();
            array_splice($ordered, $to, 0, array_splice($ordered, $from, 1));

            foreach ($ordered as $index => $orderedPhoto) {
                $orderedPhoto->update(['sort_order' => $index + 1, 'is_cover' => $index === 0]);
            }
        });
    }
}

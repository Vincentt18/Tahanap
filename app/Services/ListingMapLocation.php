<?php

namespace App\Services;

use App\Models\Listing;

class ListingMapLocation
{
    /**
     * @return array{latitude: float, longitude: float, approximate: bool}
     */
    public function coordinates(Listing $listing, bool $showPreciseLocation): array
    {
        return [
            'latitude' => $showPreciseLocation
                ? (float) $listing->latitude
                : round((float) $listing->latitude, 2),
            'longitude' => $showPreciseLocation
                ? (float) $listing->longitude
                : round((float) $listing->longitude, 2),
            'approximate' => ! $showPreciseLocation,
        ];
    }
}

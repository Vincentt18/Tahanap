<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ReferencePoint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class WalkingRouteFinder
{
    public function isEnabled(): bool
    {
        return filled(config('services.walking_routes.url'));
    }

    /**
     * Ask the OSRM service for walking distances along real paths. Only map positions are sent.
     *
     * @param  Collection<int, Listing>  $listings
     * @return array<int, int|null> Meters by listing ID, or null when no path was found.
     *
     * @throws ConnectionException|RequestException|UnexpectedValueException
     */
    public function distances(ReferencePoint $referencePoint, Collection $listings): array
    {
        $listings = $listings->values();
        $coordinates = collect([$referencePoint, ...$listings])
            ->map(fn (ReferencePoint|Listing $place): string => sprintf('%.5F,%.5F', $place->longitude, $place->latitude))
            ->implode(';');

        $result = Http::withUserAgent(config('services.walking_routes.user_agent'))
            ->connectTimeout(5)
            ->timeout(20)
            ->get(rtrim(config('services.walking_routes.url'), '/').'/table/v1/foot/'.$coordinates, [
                'sources' => 0,
                'annotations' => 'distance',
            ])
            ->throw()
            ->json();

        $distances = $result['distances'][0] ?? null;

        if (($result['code'] ?? null) !== 'Ok' || ! is_array($distances) || count($distances) !== $listings->count() + 1) {
            throw new UnexpectedValueException('The walking route service sent an answer that could not be read.');
        }

        $metersToStartPath = $result['sources'][0]['distance'] ?? 0;

        return $listings->mapWithKeys(function (Listing $listing, int $index) use ($distances, $result, $metersToStartPath): array {
            $meters = $distances[$index + 1];
            $metersFromPath = $result['destinations'][$index + 1]['distance'] ?? 0;

            return [$listing->getKey() => $meters === null ? null : (int) round($meters + $metersToStartPath + $metersFromPath)];
        })->all();
    }
}

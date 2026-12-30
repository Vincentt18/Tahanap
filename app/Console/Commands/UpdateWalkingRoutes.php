<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Models\ReferencePoint;
use App\Services\WalkingRouteFinder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use UnexpectedValueException;

#[Signature('walking-routes:update')]
#[Description('Find real walking distances for listings that do not have them yet')]
class UpdateWalkingRoutes extends Command
{
    private const int LISTINGS_PER_REQUEST = 50;

    public function handle(WalkingRouteFinder $routeFinder): int
    {
        if (! $routeFinder->isEnabled()) {
            $this->info('Walking routes are turned off. Estimates are used instead.');

            return self::SUCCESS;
        }

        $savedCount = 0;
        $hasFailed = false;

        foreach (ReferencePoint::query()->where('is_active', true)->orderBy('id')->get() as $referencePoint) {
            try {
                $savedCount += $this->updateFor($referencePoint, $routeFinder);
            } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
                $this->error("Could not get walking routes near {$referencePoint->name}: {$exception->getMessage()}");
                $hasFailed = true;
            }
        }

        $this->info("Saved {$savedCount} walking routes.");

        return $hasFailed ? self::FAILURE : self::SUCCESS;
    }

    private function updateFor(ReferencePoint $referencePoint, WalkingRouteFinder $routeFinder): int
    {
        $savedCount = 0;

        Listing::query()
            ->published()
            ->whereDoesntHave('walkingRoutes', fn (Builder $query) => $query->whereKey($referencePoint->getKey()))
            ->select(['id', 'latitude', 'longitude'])
            ->chunkById(self::LISTINGS_PER_REQUEST, function (Collection $listings) use ($referencePoint, $routeFinder, &$savedCount): void {
                $distances = $routeFinder->distances($referencePoint, $listings);
                $savedCount += $this->save($referencePoint, $listings, $distances);
                Sleep::for(1)->second();
            });

        return $savedCount;
    }

    /**
     * Skip places that were moved while the service was answering; the next run picks them up.
     *
     * @param  Collection<int, Listing>  $listings
     * @param  array<int, int|null>  $distances
     */
    private function save(ReferencePoint $referencePoint, Collection $listings, array $distances): int
    {
        $currentPoint = $referencePoint->fresh();

        if ($currentPoint === null || ! $this->isSamePlace($currentPoint, $referencePoint)) {
            return 0;
        }

        $currentListings = Listing::query()->findMany($listings->modelKeys(), ['id', 'latitude', 'longitude'])->keyBy('id');

        return DB::table('walking_routes')->insertOrIgnore($listings
            ->filter(fn (Listing $listing): bool => $currentListings->has($listing->getKey())
                && $this->isSamePlace($currentListings[$listing->getKey()], $listing))
            ->map(fn (Listing $listing): array => [
                'listing_id' => $listing->getKey(),
                'reference_point_id' => $referencePoint->getKey(),
                'meters' => $distances[$listing->getKey()],
            ])
            ->values()
            ->all());
    }

    private function isSamePlace(Listing|ReferencePoint $current, Listing|ReferencePoint $previous): bool
    {
        return $current->latitude === $previous->latitude && $current->longitude === $previous->longitude;
    }
}

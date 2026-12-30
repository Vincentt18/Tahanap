<?php

namespace App\Console\Commands;

use App\Models\SavedSearch;
use App\Notifications\SavedSearchMatched;
use App\Services\ListingSearch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('saved-searches:alert')]
#[Description('Email tenants about new listings that match their saved searches')]
class SendSavedSearchAlerts extends Command
{
    public function handle(ListingSearch $listingSearch): int
    {
        $alertCount = 0;

        SavedSearch::query()
            ->whereHas('user', fn ($query) => $query->where('role', 'tenant')->whereNotNull('email_verified_at')->whereNull('suspended_at'))
            ->with('user')
            ->eachById(function (SavedSearch $savedSearch) use ($listingSearch, &$alertCount): void {
                $matchingIds = $listingSearch->matchingIds($savedSearch->filters) ?? [];
                $seenIds = $savedSearch->seenListings()->pluck('listings.id')->all();
                $newIds = array_values(array_diff($matchingIds, $seenIds));

                if ($newIds === []) {
                    return;
                }

                DB::transaction(function () use ($savedSearch, $newIds): void {
                    $savedSearch->seenListings()->attach($newIds);
                    $savedSearch->user->notify(new SavedSearchMatched($savedSearch, $newIds));
                });
                $alertCount++;
            });

        $this->info("Sent {$alertCount} saved search alerts.");

        return self::SUCCESS;
    }
}

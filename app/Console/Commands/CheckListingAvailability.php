<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Models\User;
use App\Notifications\AvailabilityCheckDue;
use App\Notifications\ListingsHidden;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

#[Signature('listings:check-availability')]
#[Description('Ask landlords if older listings are still available and hide the ones without an answer')]
class CheckListingAvailability extends Command
{
    public function handle(): int
    {
        $hiddenCount = $this->updateAndNotify(
            fn (Builder $query) => $query->where('availability_reminded_at', '<=', now()->subDays(Listing::AVAILABILITY_ANSWER_DAYS)),
            'paused_at',
            ListingsHidden::class,
        );
        $remindedCount = $this->updateAndNotify(
            fn (Builder $query) => $query
                ->whereNull('availability_reminded_at')
                ->whereRaw('COALESCE(availability_confirmed_at, approved_at, created_at) <= ?', [
                    now()->subDays(Listing::AVAILABILITY_CHECK_DAYS)->toDateTimeString(),
                ]),
            'availability_reminded_at',
            AvailabilityCheckDue::class,
        );

        $this->info("Asked about {$remindedCount} listings and hid {$hiddenCount} without an answer.");

        return self::SUCCESS;
    }

    /**
     * Mark each landlord's matching listings and send one email about all of them.
     *
     * @param  callable(Builder<Listing>): Builder<Listing>  $filter
     * @param  class-string<AvailabilityCheckDue|ListingsHidden>  $notification
     */
    private function updateAndNotify(callable $filter, string $column, string $notification): int
    {
        $count = 0;

        User::query()
            ->whereHas('listings', fn (Builder $query) => $filter($query->published()))
            ->eachById(function (User $landlord) use ($filter, $column, $notification, &$count): void {
                $listingIds = $filter($landlord->listings()->getQuery()->published())->pluck('listings.id')->all();

                DB::transaction(function () use ($landlord, $listingIds, $column, $notification): void {
                    Listing::query()->whereKey($listingIds)->toBase()->update([$column => now()]);
                    $landlord->notify(new $notification($listingIds));
                });

                $count += count($listingIds);
            });

        return $count;
    }
}

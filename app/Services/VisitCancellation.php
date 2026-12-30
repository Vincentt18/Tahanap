<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\VisitRequestCancelled;
use Illuminate\Database\Eloquent\Builder;

class VisitCancellation
{
    /**
     * Cancel the upcoming visits of a tenant or landlord and tell the other person. Holding the
     * landlord's listings keeps a new visit from being booked in the meantime.
     */
    public function cancelForUser(User $user): void
    {
        $user->listings()->orderBy('id')->lockForUpdate()->pluck('id');

        $visits = VisitRequest::query()->where(fn (Builder $query) => $query
            ->where('user_id', $user->getKey())
            ->orWhereHas('listing', fn (Builder $listingQuery) => $listingQuery->where('user_id', $user->getKey())));

        $this->cancel($visits, $user);
    }

    /**
     * Cancel the upcoming visits to a listing and tell the tenants. Holding the listing keeps a
     * new visit from being booked in the meantime, so call this first in the transaction.
     *
     * @return int The number of cancelled visits.
     */
    public function cancelForListing(Listing $listing, bool $isRemovedByAdmin = false): int
    {
        Listing::query()->whereKey($listing->getKey())->lockForUpdate()->first();

        return $this->cancel(VisitRequest::query()->whereBelongsTo($listing), $listing->landlord, $isRemovedByAdmin);
    }

    /**
     * @param  Builder<VisitRequest>  $visits
     */
    private function cancel(Builder $visits, User $cancelledBy, bool $isRemovedByAdmin = false): int
    {
        return $visits->upcoming()
            ->with(['tenant', 'listing.landlord'])
            ->get()
            ->each(function (VisitRequest $visitRequest) use ($cancelledBy, $isRemovedByAdmin): void {
                $visitRequest->update(['status' => 'cancelled']);
                $otherPerson = $visitRequest->tenant->is($cancelledBy)
                    ? $visitRequest->listing->landlord
                    : $visitRequest->tenant;

                if (! $otherPerson->isSuspended()) {
                    $otherPerson->notify(new VisitRequestCancelled($visitRequest, $isRemovedByAdmin));
                }
            })
            ->count();
    }
}

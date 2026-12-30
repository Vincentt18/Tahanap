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
     * Cancel the upcoming visits of a tenant or landlord and tell the other person.
     */
    public function cancelForUser(User $user): void
    {
        $visits = VisitRequest::query()->where(fn (Builder $query) => $query
            ->where('user_id', $user->getKey())
            ->orWhereHas('listing', fn (Builder $listingQuery) => $listingQuery->where('user_id', $user->getKey())));

        $this->cancel($visits, $user);
    }

    /**
     * Cancel the upcoming visits to a listing and tell the tenants.
     */
    public function cancelForListing(Listing $listing): void
    {
        $this->cancel(VisitRequest::query()->whereBelongsTo($listing), $listing->landlord);
    }

    /**
     * @param  Builder<VisitRequest>  $visits
     */
    private function cancel(Builder $visits, User $cancelledBy): void
    {
        $visits->upcoming()
            ->with(['tenant', 'listing.landlord'])
            ->get()
            ->each(function (VisitRequest $visitRequest) use ($cancelledBy): void {
                $visitRequest->update(['status' => 'cancelled']);
                $otherPerson = $visitRequest->tenant->is($cancelledBy)
                    ? $visitRequest->listing->landlord
                    : $visitRequest->tenant;

                if (! $otherPerson->isSuspended()) {
                    $otherPerson->notify(new VisitRequestCancelled($visitRequest));
                }
            });
    }
}

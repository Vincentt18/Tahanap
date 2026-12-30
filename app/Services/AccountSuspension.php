<?php

namespace App\Services;

use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\AccountStatusChanged;
use App\Notifications\VisitRequestCancelled;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AccountSuspension
{
    /**
     * Block the account and cancel its upcoming visits so nobody travels to meet them.
     */
    public function suspend(User $user, User $admin, string $reason): void
    {
        DB::transaction(function () use ($user, $admin, $reason): void {
            $user->update([
                'suspended_at' => now(),
                'suspension_reason' => $reason,
                'suspended_by' => $admin->getKey(),
            ]);

            VisitRequest::query()
                ->upcoming()
                ->where(fn (Builder $query) => $query
                    ->where('user_id', $user->getKey())
                    ->orWhereHas('listing', fn (Builder $listingQuery) => $listingQuery->where('user_id', $user->getKey())))
                ->with(['tenant', 'listing.landlord'])
                ->get()
                ->each(function (VisitRequest $visitRequest) use ($user): void {
                    $visitRequest->update(['status' => 'cancelled']);
                    $otherPerson = $visitRequest->tenant->is($user)
                        ? $visitRequest->listing->landlord
                        : $visitRequest->tenant;

                    if (! $otherPerson->isSuspended()) {
                        $otherPerson->notify(new VisitRequestCancelled($visitRequest));
                    }
                });

            $user->notify(new AccountStatusChanged(isSuspended: true, reason: $reason));
        });
    }

    public function restore(User $user): void
    {
        $user->update([
            'suspended_at' => null,
            'suspension_reason' => null,
            'suspended_by' => null,
        ]);

        $user->notify(new AccountStatusChanged(isSuspended: false));
    }
}

<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\ConversationReport;
use App\Models\User;
use App\Notifications\AccountStatusChanged;
use Illuminate\Support\Facades\DB;

class AccountSuspension
{
    public function __construct(private VisitCancellation $visitCancellation) {}

    /**
     * Block the account, cancel its upcoming visits so nobody travels to meet them, and close the reports about it.
     */
    public function suspend(User $user, User $admin, string $reason): void
    {
        DB::transaction(function () use ($user, $admin, $reason): void {
            $user->update([
                'suspended_at' => now(),
                'suspension_reason' => $reason,
                'suspended_by' => $admin->getKey(),
            ]);

            $this->visitCancellation->cancelForUser($user);
            ConversationReport::query()->whereBelongsTo($user, 'reportedUser')->where('status', 'open')->update(['status' => 'resolved']);
            AdminAction::record($admin, 'account_suspended', $user->historyName(), $reason);
            $user->notify(new AccountStatusChanged(isSuspended: true, reason: $reason));
        });
    }

    public function restore(User $user, User $admin): void
    {
        DB::transaction(function () use ($user, $admin): void {
            $user->update([
                'suspended_at' => null,
                'suspension_reason' => null,
                'suspended_by' => null,
            ]);

            AdminAction::record($admin, 'account_restored', $user->historyName());
            $user->notify(new AccountStatusChanged(isSuspended: false));
        });
    }
}

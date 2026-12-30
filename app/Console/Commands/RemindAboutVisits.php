<?php

namespace App\Console\Commands;

use App\Models\VisitRequest;
use App\Notifications\VisitReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('visits:remind')]
#[Description('Remind tenants and landlords about confirmed visits in the next 24 hours')]
class RemindAboutVisits extends Command
{
    public function handle(): int
    {
        $visitCount = 0;

        VisitRequest::query()
            ->dueForReminder()
            ->with(['tenant', 'listing.landlord'])
            ->eachById(function (VisitRequest $visitRequest) use (&$visitCount): void {
                DB::transaction(function () use ($visitRequest): void {
                    $visitRequest->update(['reminded_for' => $visitRequest->requested_at]);

                    foreach ([$visitRequest->tenant, $visitRequest->listing->landlord] as $person) {
                        if (! $person->isSuspended()) {
                            $person->notify(new VisitReminder($visitRequest));
                        }
                    }
                });

                $visitCount++;
            });

        $this->info("Sent reminders for {$visitCount} visits.");

        return self::SUCCESS;
    }
}

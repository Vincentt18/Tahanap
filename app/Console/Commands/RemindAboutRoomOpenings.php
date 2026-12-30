<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Models\Room;
use App\Notifications\RoomsReadyToOpen;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

#[Signature('rooms:remind-openings')]
#[Description('Ask landlords to open rooms whose opening date has arrived')]
class RemindAboutRoomOpenings extends Command
{
    public function handle(): int
    {
        $reminderCount = 0;

        Listing::query()
            ->published()
            ->whereHas('rooms', fn (Builder $query) => $query->dueForOpeningReminder())
            ->with('landlord')
            ->eachById(function (Listing $listing) use (&$reminderCount): void {
                $rooms = $listing->rooms()->dueForOpeningReminder()->orderBy('name')->get(['id', 'name']);

                DB::transaction(function () use ($listing, $rooms): void {
                    Room::query()->whereKey($rooms->modelKeys())->toBase()->update(['opening_reminded_for' => DB::raw('available_from')]);
                    $listing->landlord->notify(new RoomsReadyToOpen($listing, $rooms->pluck('name')->all()));
                });

                $reminderCount++;
            });

        $this->info("Sent {$reminderCount} room opening reminders.");

        return self::SUCCESS;
    }
}

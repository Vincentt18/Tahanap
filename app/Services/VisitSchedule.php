<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\User;
use App\Models\VisitRequest;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VisitSchedule
{
    public const int SLOT_MINUTES = 60;

    public const int DAYS_AHEAD = 14;

    public const int MINIMUM_NOTICE_HOURS = 2;

    /**
     * Open visit times grouped by date, or null when the landlord has not set visiting hours.
     *
     * @return Collection<string, list<Carbon>>|null
     */
    public function openSlots(Listing $listing, ?VisitRequest $except = null): ?Collection
    {
        $visitingHours = $listing->visitingHours()->get()->keyBy('weekday');

        if ($visitingHours->isEmpty()) {
            return null;
        }

        $takenTimes = $listing->visitRequests()
            ->upcoming()
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->pluck('requested_at')
            ->map(fn (CarbonInterface $time): string => $time->format('Y-m-d H:i'))
            ->all();
        $earliestTime = now()->addHours(self::MINIMUM_NOTICE_HOURS);

        return collect(range(0, self::DAYS_AHEAD - 1))
            ->mapWithKeys(function (int $dayOffset) use ($visitingHours, $takenTimes, $earliestTime): array {
                $day = today()->addDays($dayOffset);
                $hours = $visitingHours->get($day->dayOfWeek);
                $slots = [];

                if ($hours !== null) {
                    $closingTime = $day->copy()->setTimeFromTimeString($hours->ends_at);
                    $slot = $day->copy()->setTimeFromTimeString($hours->starts_at);

                    while ($slot->copy()->addMinutes(self::SLOT_MINUTES)->lte($closingTime)) {
                        if ($slot->gte($earliestTime) && ! in_array($slot->format('Y-m-d H:i'), $takenTimes, true)) {
                            $slots[] = $slot->copy();
                        }

                        $slot->addMinutes(self::SLOT_MINUTES);
                    }
                }

                return [$day->toDateString() => $slots];
            })
            ->filter();
    }

    /**
     * Save a visit while holding the listing, so two tenants cannot take the same time.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $save
     * @return TResult
     *
     * @throws ValidationException
     */
    public function book(Listing $listing, User $tenant, CarbonInterface $time, Closure $save, ?VisitRequest $except = null): mixed
    {
        return DB::transaction(function () use ($listing, $tenant, $time, $save, $except): mixed {
            $currentListing = Listing::query()->whereKey($listing->getKey())->lockForUpdate()->first();

            if (! $currentListing?->isPublished()) {
                throw ValidationException::withMessages(['requested_at' => __('This listing is not public right now.')]);
            }

            $openSlots = $this->openSlots($listing, $except);

            if ($openSlots !== null) {
                $hasOtherVisit = $tenant->visitRequests()
                    ->whereBelongsTo($listing)
                    ->upcoming()
                    ->when($except !== null, fn ($query) => $query->whereKeyNot($except->getKey()))
                    ->exists();

                if ($hasOtherVisit) {
                    throw ValidationException::withMessages([
                        'requested_at' => __('You already have an upcoming visit here. You can reschedule it from your account.'),
                    ]);
                }

                $isOpen = $openSlots->flatten()->contains(
                    fn (CarbonInterface $slot): bool => $slot->format('Y-m-d H:i') === $time->format('Y-m-d H:i'),
                );

                if (! $isOpen) {
                    throw ValidationException::withMessages([
                        'requested_at' => __('That time is no longer open. Please choose another one.'),
                    ]);
                }
            }

            return $save();
        });
    }
}

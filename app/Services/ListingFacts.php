<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Short facts about a listing, each with an icon. Rooms must be loaded.
 */
class ListingFacts
{
    /**
     * What tenants ask first: is there space, who can stay, and is there a curfew.
     *
     * @return list<array{string, string}>
     */
    public function forCard(Listing $listing): array
    {
        if ($listing->rooms->isEmpty()) {
            return [];
        }

        $rooms = $this->relevantRooms($listing);

        return [
            $this->freeBeds($listing) ?? $this->nextOpening($listing) ?? $this->availableRooms($listing),
            $this->genderPolicy($rooms),
            $this->curfew($rooms),
        ];
    }

    /**
     * @return list<array{string, string}>
     */
    public function forPage(Listing $listing): array
    {
        $facts = [];
        if ($listing->rooms->isNotEmpty()) {
            $rooms = $this->relevantRooms($listing);
            $facts = [
                $this->availableRooms($listing),
                $this->freeBeds($listing),
                $this->nextOpening($listing),
                $this->genderPolicy($rooms),
                $this->curfew($rooms),
            ];
        }

        foreach (['wi-fi' => 'wifi', 'water' => 'water'] as $slug => $icon) {
            $amenity = $listing->amenities->firstWhere('slug', $slug);
            $facts[] = $amenity === null ? null : [$icon, __($amenity->name)];
        }

        return array_values(array_filter($facts));
    }

    /**
     * @return Collection<int, Room>
     */
    private function relevantRooms(Listing $listing): Collection
    {
        $availableRooms = $listing->rooms->filter(fn (Room $room): bool => $room->isAvailable());

        return $availableRooms->isNotEmpty() ? $availableRooms : $listing->rooms;
    }

    /**
     * @return array{string, string}
     */
    private function availableRooms(Listing $listing): array
    {
        $count = $listing->rooms->filter(fn (Room $room): bool => $room->isAvailable())->count();

        return ['door', $count > 0 ? trans_choice(':count room available|:count rooms available', $count) : __('No rooms available')];
    }

    /**
     * @return array{string, string}|null
     */
    private function freeBeds(Listing $listing): ?array
    {
        $count = $listing->freeBedCount();

        return $count > 0 ? ['bed', trans_choice(':count bed left|:count beds left', $count)] : null;
    }

    /**
     * @return array{string, string}|null
     */
    private function nextOpening(Listing $listing): ?array
    {
        $date = $listing->nextOpening();

        return $date === null ? null : ['calendar', __('Available from :date', ['date' => $date->format('M j, Y')])];
    }

    /**
     * @param  Collection<int, Room>  $rooms
     * @return array{string, string}
     */
    private function genderPolicy(Collection $rooms): array
    {
        $policies = $rooms->pluck('gender_policy')->unique();

        return ['users', $policies->count() > 1 ? __('Who can stay varies by room') : match ($policies->first()) {
            'women_only' => __('Women only'),
            'men_only' => __('Men only'),
            default => __('Any gender'),
        }];
    }

    /**
     * @param  Collection<int, Room>  $rooms
     * @return array{string, string}
     */
    private function curfew(Collection $rooms): array
    {
        $curfews = $rooms->map(fn (Room $room): ?string => $room->curfew ? Carbon::parse($room->curfew)->format('g:i A') : null)->unique();

        return ['clock', match (true) {
            $curfews->count() > 1 => __('Curfew varies by room'),
            $curfews->first() !== null => __('Curfew :time', ['time' => $curfews->first()]),
            default => __('No curfew'),
        }];
    }
}

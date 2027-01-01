<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Photo;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Signs of a fake listing, for an admin to check before approving. They never decide anything themselves.
 */
class ListingWarnings
{
    /**
     * Similar rooms are looked for close by first, then in a wider area.
     */
    private const array DISTANCES_IN_KILOMETERS = [2, 10];

    private const float KILOMETERS_PER_DEGREE = 111.195;

    private const int FEWEST_SIMILAR_LISTINGS = 3;

    private const float LOW_RENT_SHARE = 0.5;

    private const int MAX_PHOTO_PAIRS = 4;

    private const int MAX_SENTENCES = 3;

    private const string MONEY = '(?:pay|paying|payments?|deposits?|down ?payments?|reservations?|fees?|gcash|maya|money|bayad|bayaran|magbayad|deposito|mag-?deposit|mag-?down|padala|magpadala|ipadala)';

    private const string SEEING = '(?:visit|visits|visiting|view|viewing|see|seeing|tour|inspection|bumisita|bisita|bisitahin|pagbisita|bibisita|makita|tingnan|pagtingin|tumingin)';

    /**
     * Ways to ask for money before someone has seen the room, in English and Filipino.
     */
    private const array EARLY_PAYMENT = [
        '/\b'.self::MONEY.'\b[^,;]{0,60}\b(?:before|prior to|bago)\b.{0,25}\b'.self::SEEING.'\b/iu',
        '/\b(?:before|bago)\b.{0,15}\b'.self::SEEING.'\b.{0,40}\b(?:pay|send|magbayad|magpadala|ipadala)\b/iu',
        '/\b(?:pay|payment|deposit|down ?payment|bayad|magbayad|deposito|mag-?deposit|mag-?down|gcash)\s+(?:po\s+)?(?:first|muna)\b/iu',
        '/\b(?:reservation|holding)\s+fees?\b/iu',
        '/\bpay\b.{0,30}\bto\s+(?:reserve|hold|secure)\b/iu',
    ];

    /**
     * Sentences that say the opposite, such as “Do not pay before you visit”.
     */
    private const array NO_EARLY_PAYMENT = [
        "/\\b(?:do not|don't|never|no need to|huwag|wag|hindi kailangang?)\\s+(?:\\w+\\s+){0,2}(?:pay|send|deposit|magbayad|magpadala|magdeposit|bayad)\\b/iu",
        '/\b(?:no|walang|without)\s+(?:\w+\s+)?'.self::MONEY.'\b/iu',
        '/\b(?:after|pagkatapos)\b.{0,20}\b'.self::SEEING.'\b/iu',
    ];

    private const string NO_VIEWING = '/\b(?:no|walang|without)\s+(?:site visits?|ocular|viewings?|tours?)\b(?!\s+fees?)|\b(?:cannot|can\'t|not)\s+(?:be\s+)?(?:viewed|available for viewing)\b/iu';

    public function __construct(private PhotoFingerprint $photoFingerprint) {}

    /**
     * Rooms and photos must be loaded.
     *
     * @return array{warnings: list<array{icon: string, title: string, text: string, listing: ?Listing, photoPairs: list<array{Photo, Photo}>}>, isRentCompared: bool}
     */
    public function for(Listing $listing): array
    {
        $similarRents = $this->similarRents($listing);

        return [
            'warnings' => [
                ...$this->lowRents($listing, $similarRents),
                ...$this->copiedPhotos($listing),
                ...$this->paymentRequests($listing),
            ],
            'isRentCompared' => $similarRents !== [],
        ];
    }

    /**
     * The warnings that a room edit can cause, each with the rent it is about, or 0 for a sentence. Rooms must be loaded.
     *
     * @return array<string, int>
     */
    public function roomWarnings(Listing $listing): array
    {
        $warnings = [];
        foreach ($this->cheapRooms($listing, $this->similarRents($listing)) as ['room' => $room]) {
            $warnings['rent:'.$room->room_type] = $room->monthly_rent;
        }
        foreach ($this->paymentSentences($listing) as $sentence) {
            $warnings['text:'.$sentence] = 0;
        }

        return $warnings;
    }

    /**
     * True when a warning was not there before, or when a low rent became even lower.
     *
     * @param  array<string, int>  $before
     * @param  array<string, int>  $after
     */
    public function hasNewRoomWarning(array $before, array $after): bool
    {
        return collect($after)->contains(fn (int $rent, string $warning): bool => ! isset($before[$warning]) || $rent < $before[$warning]);
    }

    /**
     * @param  array<string, array{rents: Collection<int, int>, kilometers: int}>  $similarRents
     * @return list<array{icon: string, title: string, text: string, listing: null, photoPairs: array{}}>
     */
    private function lowRents(Listing $listing, array $similarRents): array
    {
        return array_map(fn (array $cheapRoom): array => $this->warning('chart', __('Very low rent'), __('“:room” costs ₱:rent a month. Similar rooms within :kilometers km usually cost about ₱:usual (:count listings compared).', [
            'room' => $cheapRoom['room']->name,
            'rent' => number_format($cheapRoom['room']->monthly_rent),
            'kilometers' => $cheapRoom['kilometers'],
            'usual' => number_format($cheapRoom['usualRent']),
            'count' => $cheapRoom['comparedCount'],
        ])), $this->cheapRooms($listing, $similarRents));
    }

    /**
     * Compares only the cheapest room of each type, once.
     *
     * @param  array<string, array{rents: Collection<int, int>, kilometers: int}>  $similarRents
     * @return list<array{room: Room, usualRent: int, comparedCount: int, kilometers: int}>
     */
    private function cheapRooms(Listing $listing, array $similarRents): array
    {
        $cheapRooms = [];

        foreach ($similarRents as $roomType => ['rents' => $rents, 'kilometers' => $kilometers]) {
            $room = $listing->rooms->where('room_type', $roomType)->sortBy('monthly_rent')->first();
            $usualRent = (int) round((float) $rents->median());

            if ($room->monthly_rent < $usualRent * self::LOW_RENT_SHARE) {
                $cheapRooms[] = ['room' => $room, 'usualRent' => $usualRent, 'comparedCount' => $rents->count(), 'kilometers' => $kilometers];
            }
        }

        return $cheapRooms;
    }

    /**
     * The lowest rent in each similar public listing of other landlords, by room type. Types with too few are left out.
     *
     * @return array<string, array{rents: Collection<int, int>, kilometers: int}>
     */
    private function similarRents(Listing $listing): array
    {
        $roomTypes = $listing->rooms->pluck('room_type')->unique()->values();
        if ($roomTypes->isEmpty()) {
            return [];
        }

        $farthest = max(self::DISTANCES_IN_KILOMETERS);
        $rooms = Room::query()
            ->select(['rooms.listing_id', 'rooms.room_type'])
            ->selectRaw('MIN(rooms.monthly_rent) as lowest_rent')
            ->whereIn('rooms.room_type', $roomTypes)
            ->whereHas('listing', fn (Builder $query) => $query
                ->published()
                ->where('listings.user_id', '!=', $listing->user_id)
                ->whereBetween('listings.latitude', $this->range((float) $listing->latitude, $farthest / self::KILOMETERS_PER_DEGREE))
                ->whereBetween('listings.longitude', $this->range((float) $listing->longitude, $farthest / $this->kilometersPerLongitudeDegree($listing))))
            ->with('listing:id,latitude,longitude')
            ->groupBy('rooms.listing_id', 'rooms.room_type')
            ->get();
        $similarRents = [];

        foreach ($roomTypes as $roomType) {
            foreach (self::DISTANCES_IN_KILOMETERS as $kilometers) {
                $rents = $rooms
                    ->filter(fn (Room $room): bool => $room->room_type === $roomType && $this->kilometersBetween($listing, $room->listing) <= $kilometers)
                    ->map(fn (Room $room): int => (int) $room->getAttribute('lowest_rent'))
                    ->values();

                if ($rents->count() >= self::FEWEST_SIMILAR_LISTINGS) {
                    $similarRents[$roomType] = ['rents' => $rents, 'kilometers' => $kilometers];

                    break;
                }
            }
        }

        return $similarRents;
    }

    /**
     * Photos that another landlord also uses, grouped by the other listing. Rejected and hidden listings count too.
     *
     * @return list<array{icon: string, title: string, text: string, listing: Listing, photoPairs: list<array{Photo, Photo}>}>
     */
    private function copiedPhotos(Listing $listing): array
    {
        $fingerprints = $listing->photos->filter(fn (Photo $photo): bool => filled($photo->fingerprint))->pluck('fingerprint', 'id')->all();
        if ($fingerprints === []) {
            return [];
        }

        $copies = $this->photoFingerprint->copies($fingerprints, Photo::query()
            ->where('fingerprint', '!=', '')
            ->whereHas('listing', fn (Builder $query) => $query->where('user_id', '!=', $listing->user_id))
            ->orderBy('id')
            ->pluck('fingerprint', 'id')
            ->all());

        return Photo::query()
            ->with('listing.landlord:id,name')
            ->findMany(array_unique($copies))
            ->groupBy('listing_id')
            ->map(function (Collection $otherPhotos) use ($listing, $copies): array {
                $pairs = $listing->photos
                    ->filter(fn (Photo $photo): bool => isset($copies[$photo->id]) && $otherPhotos->contains('id', $copies[$photo->id]))
                    ->map(fn (Photo $photo): array => [$photo, $otherPhotos->firstWhere('id', $copies[$photo->id])])
                    ->values();
                $otherListing = $otherPhotos->first()->listing;

                return $this->warning(
                    'camera',
                    __('Photos used by another landlord'),
                    trans_choice(':count photo looks the same as one in “:title” by :name. Find out whose photo it is.|:count photos look the same as ones in “:title” by :name. Find out whose photos they are.', $pairs->count(), ['title' => $otherListing->title, 'name' => $otherListing->landlord->name]),
                    $otherListing,
                    $pairs->take(self::MAX_PHOTO_PAIRS)->all(),
                );
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{icon: string, title: string, text: string, listing: null, photoPairs: array{}}>
     */
    private function paymentRequests(Listing $listing): array
    {
        return $this->paymentSentences($listing)->take(self::MAX_SENTENCES)->map(fn (string $sentence): array => $this->warning(
            'flag',
            __('May ask for money before a visit'),
            __('The listing says: “:sentence”', ['sentence' => Str::limit(Str::squish($sentence), 200)]),
        ))->values()->all();
    }

    /**
     * @return Collection<int, string>
     */
    private function paymentSentences(Listing $listing): Collection
    {
        return collect([$listing->title, $listing->description, ...$listing->rooms->pluck('name')])
            ->flatMap(fn (?string $text): array => preg_split('/(?<=[.!?])\s+|[\r\n]+/u', str_replace('’', "'", (string) $text), flags: PREG_SPLIT_NO_EMPTY) ?: [])
            ->filter(fn (string $sentence): bool => $this->asksForEarlyPayment($sentence))
            ->unique();
    }

    private function asksForEarlyPayment(string $sentence): bool
    {
        $matches = fn (string $pattern): bool => preg_match($pattern, $sentence) === 1;

        return $matches(self::NO_VIEWING)
            || (collect(self::EARLY_PAYMENT)->contains($matches) && ! collect(self::NO_EARLY_PAYMENT)->contains($matches));
    }

    /**
     * @param  list<array{Photo, Photo}>  $photoPairs
     * @return array{icon: string, title: string, text: string, listing: ?Listing, photoPairs: list<array{Photo, Photo}>}
     */
    private function warning(string $icon, string $title, string $text, ?Listing $listing = null, array $photoPairs = []): array
    {
        return compact('icon', 'title', 'text', 'listing', 'photoPairs');
    }

    private function kilometersBetween(Listing $from, Listing $to): float
    {
        return hypot(
            ((float) $to->latitude - (float) $from->latitude) * self::KILOMETERS_PER_DEGREE,
            ((float) $to->longitude - (float) $from->longitude) * $this->kilometersPerLongitudeDegree($from),
        );
    }

    private function kilometersPerLongitudeDegree(Listing $listing): float
    {
        return self::KILOMETERS_PER_DEGREE * max(0.01, cos(deg2rad((float) $listing->latitude)));
    }

    /**
     * @return array{float, float}
     */
    private function range(float $center, float $distance): array
    {
        return [$center - $distance, $center + $distance];
    }
}

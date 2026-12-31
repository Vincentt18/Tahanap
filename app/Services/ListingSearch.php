<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ReferencePoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class ListingSearch
{
    private const array DEFAULT_FILTERS = [
        'availability' => 'available',
        'sort' => 'newest',
        'utilities' => [],
    ];

    /**
     * Water, electricity, and Wi-Fi first, then the other amenities.
     */
    public const array UTILITIES = ['water' => 'Water', 'electricity' => 'Electricity', 'wi-fi' => 'Wi-Fi'];

    public const array AMENITIES = [
        'air-conditioning' => 'Air conditioning',
        'own-bathroom' => 'Own bathroom',
        'kitchen-access' => 'Kitchen access',
        'laundry-area' => 'Laundry area',
        'parking' => 'Parking',
    ];

    /**
     * Choices for the walking time. “20” keeps its first meaning because saved searches use it.
     */
    public const array WALKING_TIMES = [
        '5' => 'Up to 5 minutes',
        '10' => 'Up to 10 minutes',
        '15' => 'Up to 15 minutes',
        self::UP_TO_20_MINUTES => 'Up to 20 minutes',
        '20' => '20 minutes or more',
    ];

    private const string UP_TO_20_MINUTES = 'max20';

    /**
     * Choices for the longest acceptable minimum stay, in months.
     */
    public const array MINIMUM_STAYS = ['1', '3', '6'];

    public function __construct(private WalkingTimeEstimator $walkingTimeEstimator) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function withDefaults(array $filters): array
    {
        return array_merge(self::DEFAULT_FILTERS, array_filter($filters, fn (mixed $value): bool => $value !== null));
    }

    /**
     * Describe the filters in use, each with the search that remains when it is removed.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{label: string, query: array<string, mixed>}>
     */
    public function activeFilterTags(array $filters, ?ReferencePoint $referencePoint): array
    {
        $active = array_filter($filters, fn (mixed $value, string $key): bool => $value !== (self::DEFAULT_FILTERS[$key] ?? null) && $value !== '', ARRAY_FILTER_USE_BOTH);
        $without = fn (string ...$keys): array => Arr::except($active, $keys);
        $walkingTime = (string) ($filters['walking_minutes'] ?? '');
        $curfew = $filters['curfew'] ?? null;
        $tags = [
            'q' => fn (): string => '“'.$filters['q'].'”',
            'reference_point_id' => fn (): string => __('Near :place', ['place' => $referencePoint?->name]),
            'walking_minutes' => fn (): string => $walkingTime === '20' ? __('20 minutes or more') : __('Up to :count minutes’ walk', ['count' => $walkingTime === self::UP_TO_20_MINUTES ? 20 : (int) $walkingTime]),
            'min_rent' => fn (): string => __('From ₱:amount', ['amount' => number_format((int) $filters['min_rent'])]),
            'max_rent' => fn (): string => __('Up to ₱:amount', ['amount' => number_format((int) $filters['max_rent'])]),
            'room_type' => fn (): string => __(ucfirst($filters['room_type'])),
            'gender_policy' => fn (): string => match ($filters['gender_policy']) {
                'women_only' => __('Women only'),
                'men_only' => __('Men only'),
                default => __('Any gender'),
            },
            'curfew' => fn (): string => $curfew === 'none' ? __('No curfew') : __('Curfew :time or later', ['time' => Carbon::parse($curfew)->format('g:i A')]),
            'visitors_allowed' => fn (): string => __('Visitors allowed'),
            'pets_allowed' => fn (): string => __('Pets allowed'),
            'minimum_stay' => fn (): string => trans_choice('Minimum stay of :count month or less|Minimum stay of :count months or less', (int) $filters['minimum_stay']),
            'availability' => fn (): string => $filters['availability'] === 'soon' ? __('Opening soon') : __('Any availability'),
        ];

        $result = [];
        foreach (array_intersect_key($tags, $active) as $key => $label) {
            $query = $key === 'reference_point_id' ? $without($key, 'walking_minutes') : $without($key);
            if ($key === 'reference_point_id' && ($query['sort'] ?? null) === 'distance') {
                unset($query['sort']);
            }
            $result[] = ['label' => $label(), 'query' => $query];
        }
        foreach ($active['utilities'] ?? [] as $utility) {
            $remaining = array_values(array_diff($active['utilities'], [$utility]));
            $result[] = [
                'label' => __([...self::UTILITIES, ...self::AMENITIES][$utility]),
                'query' => $remaining === [] ? $without('utilities') : [...$active, 'utilities' => $remaining],
            ];
        }

        return $result;
    }

    /**
     * Find approved listings that match a tenant's saved search, or null when the reference place is no longer active.
     *
     * @param  array<string, mixed>  $filters
     * @return list<int>|null
     */
    public function matchingIds(array $filters): ?array
    {
        $referencePoint = null;

        if (isset($filters['reference_point_id'])) {
            $referencePoint = ReferencePoint::query()
                ->where('is_active', true)
                ->find($filters['reference_point_id']);

            if ($referencePoint === null) {
                return null;
            }
        }

        return $this->query([...$this->withDefaults($filters), 'sort' => 'newest'], $referencePoint, canSearchAddress: true)
            ->pluck('listings.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Search addresses only for people who may see them; otherwise a search could reveal a hidden address.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Listing>
     */
    public function query(array $filters, ?ReferencePoint $referencePoint, bool $canSearchAddress = false): Builder
    {
        $query = Listing::query()
            ->select('listings.*')
            ->published()
            ->whereHas('rooms', fn (Builder $roomQuery) => $this->applyRoomFilters($roomQuery, $filters))
            ->with([
                'cardPhotos',
                'rooms' => fn (Relation $roomRelation) => $this->applyRoomFilters($roomRelation->getQuery(), $filters),
                'amenities',
                'landlord:id,role,landlord_verified_at',
            ])
            ->withMin([
                'rooms as minimum_rent' => fn (Builder $roomQuery) => $this->applyRoomFilters($roomQuery, $filters),
            ], 'monthly_rent')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        $columns = ['listings.title', 'listings.neighborhood', ...($canSearchAddress ? ['listings.address'] : [])];
        foreach ($this->searchWords($filters['q'] ?? '') as $word) {
            $query->whereAny($columns, 'like', "%{$word}%");
        }

        foreach ($filters['utilities'] ?? [] as $utility) {
            $query->whereHas('amenities', fn (Builder $amenityQuery) => $amenityQuery->where('slug', $utility));
        }

        if ($referencePoint !== null) {
            $this->applyWalkingDistance($query, $filters, $referencePoint);
        }

        match ($filters['sort'] ?? 'newest') {
            'distance' => $query->orderBy('walking_distance_squared')->orderBy('listings.id'),
            'rent' => $query->orderBy('minimum_rent')->orderBy('listings.id'),
            default => $query->latest('listings.created_at')->orderByDesc('listings.id'),
        };

        return $query;
    }

    /**
     * Every word must match, in any order, so “12 Mabini, Diliman” also finds “12 Mabini Street”.
     *
     * @return list<string>
     */
    private function searchWords(string $term): array
    {
        return preg_split('/[\s,]+/u', $term, flags: PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * @param  Builder<Listing>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyWalkingDistance(Builder $query, array $filters, ReferencePoint $referencePoint): void
    {
        $walkingExpression = $this->walkingTimeEstimator->sqlWalkingMetersSquared(
            (float) $referencePoint->latitude,
            (float) $referencePoint->longitude,
        );
        $query->leftJoin('walking_routes', fn (JoinClause $join) => $join
            ->on('walking_routes.listing_id', '=', 'listings.id')
            ->where('walking_routes.reference_point_id', $referencePoint->getKey()));
        $query->addSelect('walking_routes.meters as walking_route_meters')
            ->selectRaw($walkingExpression['sql'].' as walking_distance_squared', $walkingExpression['bindings']);

        if (isset($filters['walking_minutes'])) {
            $walkingTime = (string) $filters['walking_minutes'];
            $minimumMinutes = $walkingTime === '20';
            $thresholdMinutes = match (true) {
                $minimumMinutes => 19,
                $walkingTime === self::UP_TO_20_MINUTES => 20,
                default => (int) $walkingTime,
            };
            $thresholdMeters = $this->walkingTimeEstimator->metersForMinutes($thresholdMinutes);
            $operator = $minimumMinutes ? '>' : '<=';
            $query->whereRaw(
                '('.$walkingExpression['sql'].") {$operator} CAST(? AS DECIMAL(20, 6))",
                [...$walkingExpression['bindings'], $thresholdMeters ** 2],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyRoomFilters(Builder $query, array $filters): void
    {
        match ($filters['availability'] ?? 'available') {
            'available' => $query->available(),
            'soon' => $query->openingSoon(),
            default => $query,
        };

        if (isset($filters['min_rent'])) {
            $query->where('monthly_rent', '>=', $filters['min_rent']);
        }

        if (isset($filters['max_rent'])) {
            $query->where('monthly_rent', '<=', $filters['max_rent']);
        }

        if (isset($filters['room_type'])) {
            $query->where('room_type', $filters['room_type']);
        }

        if (isset($filters['gender_policy'])) {
            $query->where('gender_policy', $filters['gender_policy']);
        }

        if (isset($filters['visitors_allowed'])) {
            $query->whereIn('visitor_rule', ['allowed', 'day_only']);
        }

        if (isset($filters['pets_allowed'])) {
            $query->where('pets_allowed', true);
        }

        if (isset($filters['minimum_stay'])) {
            $query->where('minimum_stay_months', '<=', $filters['minimum_stay']);
        }

        if (($filters['curfew'] ?? null) === 'none') {
            $query->whereNull('curfew');
        } elseif (isset($filters['curfew'])) {
            $query->where(function (Builder $curfewQuery) use ($filters): void {
                $curfewQuery->whereNull('curfew')
                    ->orWhereTime('curfew', '>=', $filters['curfew']);
            });
        }
    }
}

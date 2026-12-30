<?php

namespace App\Services;

use App\Models\Listing;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListingStatistics
{
    /**
     * Days shown for each choice, and how many days one bar covers.
     */
    public const array PERIODS = [7 => 1, 30 => 1, 84 => 7];

    public const int DEFAULT_PERIOD = 30;

    private const array TABLES = [
        'Saves' => 'favorites',
        'Inquiries' => 'inquiries',
        'Visit requests' => 'visit_requests',
    ];

    public function recordView(Listing $listing): void
    {
        Listing::query()->whereKey($listing->getKey())->toBase()->increment('view_count');

        DB::table('listing_view_days')->upsert(
            [['listing_id' => $listing->getKey(), 'viewed_on' => today()->toDateString(), 'views' => 1]],
            ['listing_id', 'viewed_on'],
            ['views' => DB::raw('listing_view_days.views + 1')],
        );
    }

    /**
     * Compare the latest days with the same number of days before them.
     *
     * @param  list<int>  $listingIds
     * @return array{
     *     trends: array<string, array{total: int, change: int|null, bars: list<array{label: string, value: int}>}>,
     *     viewsRecordedSince: CarbonImmutable|null,
     * }
     */
    public function trends(array $listingIds, int $days): array
    {
        $start = CarbonImmutable::today()->subDays($days - 1);
        $previousStart = $start->subDays($days);
        $firstViewDay = DB::table('listing_view_days')->min('viewed_on');
        $recordedSince = $firstViewDay === null ? null : CarbonImmutable::parse($firstViewDay);

        $viewsPerDay = DB::table('listing_view_days')
            ->whereIn('listing_id', $listingIds)
            ->where('viewed_on', '>=', $previousStart->toDateString())
            ->selectRaw('viewed_on as day, SUM(views) as total')
            ->groupBy('viewed_on')
            ->pluck('total', 'day');
        $trends = ['Views' => $this->trend($viewsPerDay, $start, $days, $recordedSince?->lessThanOrEqualTo($previousStart) ?? false)];

        foreach (self::TABLES as $label => $table) {
            $countsPerDay = DB::table($table)
                ->whereIn('listing_id', $listingIds)
                ->where('created_at', '>=', $previousStart->toDateTimeString())
                ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
                ->groupByRaw('DATE(created_at)')
                ->pluck('total', 'day');
            $trends[$label] = $this->trend($countsPerDay, $start, $days, true);
        }

        return [
            'trends' => $trends,
            'viewsRecordedSince' => $recordedSince?->greaterThan($start) ? $recordedSince : null,
        ];
    }

    /**
     * @param  Collection<string, int|string>  $countsPerDay
     * @return array{total: int, change: int|null, bars: list<array{label: string, value: int}>}
     */
    private function trend(Collection $countsPerDay, CarbonImmutable $start, int $days, bool $canCompare): array
    {
        $daysPerBar = self::PERIODS[$days];
        $bars = [];

        for ($offset = 0; $offset < $days; $offset += $daysPerBar) {
            $from = $start->addDays($offset);
            $to = $from->addDays($daysPerBar - 1);
            $bars[] = [
                'label' => $daysPerBar === 1 ? $from->format('M j') : $from->format('M j').' – '.$to->format('M j'),
                'value' => $this->sumBetween($countsPerDay, $from, $to),
            ];
        }

        $total = array_sum(array_column($bars, 'value'));

        return [
            'total' => $total,
            'change' => $canCompare ? $total - $this->sumBetween($countsPerDay, $start->subDays($days), $start->subDay()) : null,
            'bars' => $bars,
        ];
    }

    /**
     * @param  Collection<string, int|string>  $countsPerDay
     */
    private function sumBetween(Collection $countsPerDay, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) $countsPerDay
            ->filter(fn (int|string $total, string $day): bool => $day >= $from->toDateString() && $day <= $to->toDateString())
            ->sum();
    }
}

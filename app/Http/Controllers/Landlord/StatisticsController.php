<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Services\ListingStatistics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function __invoke(Request $request, ListingStatistics $listingStatistics): View
    {
        $listings = $request->user()->listings()
            ->withCount(['favorites', 'inquiries', 'visitRequests', 'moveIns', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->orderByDesc('view_count')
            ->orderBy('id')
            ->get();

        $days = $request->integer('days');
        $days = array_key_exists($days, ListingStatistics::PERIODS) ? $days : ListingStatistics::DEFAULT_PERIOD;
        $selectedListing = $listings->firstWhere('id', $request->integer('listing'));

        return view('landlord.statistics', [
            ...$listingStatistics->trends($selectedListing ? [$selectedListing->getKey()] : $listings->modelKeys(), $days),
            'days' => $days,
            'selectedListing' => $selectedListing,
            'listings' => $listings,
            'totals' => [
                'Views' => (int) $listings->sum('view_count'),
                'Saves' => (int) $listings->sum('favorites_count'),
                'Inquiries' => (int) $listings->sum('inquiries_count'),
                'Visit requests' => (int) $listings->sum('visit_requests_count'),
                'Move-ins' => (int) $listings->sum('move_ins_count'),
            ],
        ]);
    }
}

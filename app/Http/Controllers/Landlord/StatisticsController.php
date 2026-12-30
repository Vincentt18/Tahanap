<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $listings = $request->user()->listings()
            ->withCount(['favorites', 'inquiries', 'visitRequests', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->orderByDesc('view_count')
            ->orderBy('id')
            ->get();

        return view('landlord.statistics', [
            'listings' => $listings,
            'totals' => [
                'Views' => (int) $listings->sum('view_count'),
                'Saves' => (int) $listings->sum('favorites_count'),
                'Inquiries' => (int) $listings->sum('inquiries_count'),
                'Visit requests' => (int) $listings->sum('visit_requests_count'),
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\ReferencePoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $tenantId = auth()->user()?->role === 'tenant' ? auth()->id() : null;
        $featuredListings = Listing::query()
            ->where('status', 'approved')
            ->where('is_featured', true)
            ->whereHas('rooms', fn ($query) => $query->where('is_available', true))
            ->with([
                'photos' => fn ($query) => $query->where('is_cover', true),
                'rooms' => fn ($query) => $query->where('is_available', true)->orderBy('monthly_rent'),
                'landlord:id,role,landlord_verified_at',
            ])
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->latest('approved_at')
            ->limit(Listing::MAX_FEATURED);

        if ($tenantId !== null) {
            $featuredListings->withExists([
                'favorites as is_favorited' => fn (Builder $query) => $query->where('user_id', $tenantId),
            ]);
        }

        return view('home', [
            'featuredListings' => $featuredListings->get(),
            'referencePoints' => ReferencePoint::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'type']),
        ]);
    }
}

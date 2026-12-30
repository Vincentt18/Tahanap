<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSavedSearchRequest;
use App\Models\ReferencePoint;
use App\Models\SavedSearch;
use App\Services\ListingSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SavedSearchController extends Controller
{
    public function index(Request $request): View
    {
        return view('tenant.saved-searches.index', [
            'savedSearches' => $request->user()->savedSearches()->latest('id')->get(),
            'referencePoints' => ReferencePoint::query()->where('is_active', true)->pluck('name', 'id'),
        ]);
    }

    public function store(StoreSavedSearchRequest $request, ListingSearch $listingSearch): RedirectResponse
    {
        $filters = $request->filters();

        DB::transaction(function () use ($request, $listingSearch, $filters): void {
            $savedSearch = $request->user()->savedSearches()->create([
                'name' => $request->validated('name'),
                'filters' => $filters,
            ]);
            $savedSearch->seenListings()->attach($listingSearch->matchingIds($filters) ?? []);
        });

        return redirect()
            ->route('tenant.saved-searches.index')
            ->with('status', 'Search saved. We will email you when a new place matches.');
    }

    public function destroy(Request $request, SavedSearch $savedSearch): RedirectResponse
    {
        abort_unless($savedSearch->user_id === $request->user()->getKey(), 404);

        $savedSearch->delete();

        return redirect()
            ->route('tenant.saved-searches.index')
            ->with('status', 'Saved search removed.');
    }
}

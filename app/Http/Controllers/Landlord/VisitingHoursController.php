<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateVisitingHoursRequest;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VisitingHoursController extends Controller
{
    public function edit(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        return view('landlord.listings.visiting-hours', [
            'listing' => $listing,
            'visitingHours' => $listing->visitingHours()->get()->keyBy('weekday'),
        ]);
    }

    public function update(UpdateVisitingHoursRequest $request, Listing $listing): RedirectResponse
    {
        DB::transaction(function () use ($request, $listing): void {
            $listing->visitingHours()->delete();
            $listing->visitingHours()->createMany($request->openDays());
        });

        return redirect()
            ->route('landlord.listings.visiting-hours.edit', $listing)
            ->with('status', 'Visiting hours saved.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlaceSuggestionRequest;
use App\Models\PlaceSuggestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlaceSuggestionController extends Controller
{
    public function create(): View
    {
        return view('place-suggestions.create');
    }

    public function store(StorePlaceSuggestionRequest $request): RedirectResponse
    {
        PlaceSuggestion::query()->create([
            'user_id' => $request->user()->getKey(),
            'name' => $request->validated('place_name'),
            'type' => $request->validated('place_type'),
            'address' => $request->validated('place_address'),
        ]);

        return redirect()
            ->route('listings.search')
            ->with('status', 'Thank you. An admin will check the place, and we will tell you when it is added.');
    }
}

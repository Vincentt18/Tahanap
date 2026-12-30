<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\PlaceSuggestion;
use App\Notifications\PlaceSuggestionReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlaceSuggestionController extends Controller
{
    public function dismiss(Request $request, PlaceSuggestion $suggestion): RedirectResponse
    {
        abort_unless($suggestion->status === 'open', 409, 'This suggestion was already handled.');

        DB::transaction(function () use ($request, $suggestion): void {
            $suggestion->update(['status' => 'dismissed']);
            AdminAction::record($request->user(), 'place_suggestion_dismissed', $suggestion->name, $suggestion->address);
            $suggestion->suggestedBy->notify(new PlaceSuggestionReviewed($suggestion->name));
        });

        return redirect()
            ->route('admin.reference-points.index')
            ->with('status', 'Suggestion dismissed.');
    }
}

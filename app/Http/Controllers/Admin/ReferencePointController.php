<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReferencePointRequest;
use App\Http\Requests\UpdateReferencePointRequest;
use App\Models\AdminAction;
use App\Models\PlaceSuggestion;
use App\Models\ReferencePoint;
use App\Notifications\PlaceSuggestionReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReferencePointController extends Controller
{
    private const int MAX_LISTED_SUGGESTIONS = 20;

    public function index(): View
    {
        return view('admin.reference-points.index', [
            'referencePoints' => ReferencePoint::query()
                ->orderBy('name')
                ->paginate(15),
            'suggestions' => PlaceSuggestion::query()
                ->where('status', 'open')
                ->with('suggestedBy:id,name,email')
                ->oldest()
                ->limit(self::MAX_LISTED_SUGGESTIONS)
                ->get(),
        ]);
    }

    /**
     * An empty form, or one filled in from a suggested place.
     */
    public function create(Request $request): View
    {
        $suggestion = PlaceSuggestion::query()->where('status', 'open')->find($request->integer('suggestion'));

        return view('admin.reference-points.form', [
            'referencePoint' => $suggestion === null ? new ReferencePoint : new ReferencePoint([
                'name' => $suggestion->name,
                'slug' => Str::slug($suggestion->name),
                'type' => $suggestion->type,
                'address' => $suggestion->address,
            ]),
            'suggestion' => $suggestion,
            'isEditing' => false,
        ]);
    }

    public function store(StoreReferencePointRequest $request): RedirectResponse
    {
        $attributes = $request->safe()->except('suggestion_id');
        $attributes['is_active'] = $request->boolean('is_active');
        DB::transaction(function () use ($request, $attributes): void {
            $referencePoint = ReferencePoint::create($attributes);
            AdminAction::record($request->user(), 'reference_point_created', $referencePoint->name);
            $this->approveSuggestion($request->integer('suggestion_id'), $referencePoint);
        });

        return redirect()
            ->route('admin.reference-points.index')
            ->with('status', 'Reference point created.');
    }

    /**
     * A place that is not active yet cannot be searched, so nobody is told about it.
     */
    private function approveSuggestion(int $suggestionId, ReferencePoint $referencePoint): void
    {
        $suggestion = PlaceSuggestion::query()->where('status', 'open')->lockForUpdate()->find($suggestionId);
        $suggestion?->update(['status' => 'approved']);

        if ($referencePoint->is_active) {
            $suggestion?->suggestedBy->notify(new PlaceSuggestionReviewed($suggestion->name, $referencePoint));
        }
    }

    public function edit(ReferencePoint $referencePoint): View
    {
        return view('admin.reference-points.form', [
            'referencePoint' => $referencePoint,
            'suggestion' => null,
            'isEditing' => true,
        ]);
    }

    public function update(
        UpdateReferencePointRequest $request,
        ReferencePoint $referencePoint,
    ): RedirectResponse {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');
        DB::transaction(function () use ($request, $referencePoint, $attributes): void {
            $referencePoint->update($attributes);
            AdminAction::record($request->user(), 'reference_point_updated', $referencePoint->name);
        });

        return redirect()
            ->route('admin.reference-points.index')
            ->with('status', 'Reference point updated.');
    }

    public function destroy(Request $request, ReferencePoint $referencePoint): RedirectResponse
    {
        DB::transaction(function () use ($request, $referencePoint): void {
            $referencePoint->delete();
            AdminAction::record($request->user(), 'reference_point_deleted', $referencePoint->name);
        });

        return redirect()
            ->route('admin.reference-points.index')
            ->with('status', 'Reference point removed.');
    }
}

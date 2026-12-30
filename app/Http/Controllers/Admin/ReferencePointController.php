<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReferencePointRequest;
use App\Http\Requests\UpdateReferencePointRequest;
use App\Models\AdminAction;
use App\Models\ReferencePoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReferencePointController extends Controller
{
    public function index(): View
    {
        return view('admin.reference-points.index', [
            'referencePoints' => ReferencePoint::query()
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.reference-points.form', [
            'referencePoint' => new ReferencePoint,
            'isEditing' => false,
        ]);
    }

    public function store(StoreReferencePointRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');
        DB::transaction(function () use ($request, $attributes): void {
            $referencePoint = ReferencePoint::create($attributes);
            AdminAction::record($request->user(), 'reference_point_created', $referencePoint->name);
        });

        return redirect()
            ->route('admin.reference-points.index')
            ->with('status', 'Reference point created.');
    }

    public function edit(ReferencePoint $referencePoint): View
    {
        return view('admin.reference-points.form', [
            'referencePoint' => $referencePoint,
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

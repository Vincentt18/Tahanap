<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReferencePointRequest;
use App\Http\Requests\UpdateReferencePointRequest;
use App\Models\ReferencePoint;
use Illuminate\Http\RedirectResponse;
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
        ReferencePoint::create($attributes);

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
        $referencePoint->update($attributes);

        return redirect()
            ->route('admin.reference-points.index')
            ->with('status', 'Reference point updated.');
    }

    public function destroy(ReferencePoint $referencePoint): RedirectResponse
    {
        $referencePoint->delete();

        return redirect()
            ->route('admin.reference-points.index')
            ->with('status', 'Reference point removed.');
    }
}

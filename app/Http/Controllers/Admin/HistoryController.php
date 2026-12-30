<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', Rule::in(array_keys(AdminAction::LABELS))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $term = trim((string) ($filters['q'] ?? ''));

        return view('admin.history', [
            'filters' => $filters,
            'actions' => AdminAction::query()
                ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
                ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $search) => $search
                    ->whereLike('admin_name', "%{$term}%")
                    ->orWhereLike('subject', "%{$term}%")))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }
}

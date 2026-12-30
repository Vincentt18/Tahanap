<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Requests\UserSearchRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(UserSearchRequest $request): View
    {
        $filters = $request->validated();
        $term = trim((string) ($filters['q'] ?? ''));

        return view('admin.users.index', [
            'filters' => $filters,
            'users' => User::query()
                ->with(['approvedVerification.reviewer:id,name', 'suspendedBy:id,name'])
                ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $search) => $search
                    ->whereLike('name', "%{$term}%")
                    ->orWhereLike('email', "%{$term}%")
                    ->orWhereLike('phone', "%{$term}%")))
                ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => match ($status) {
                    'active' => $query->whereNull('suspended_at'),
                    'suspended' => $query->whereNotNull('suspended_at'),
                    'verified' => $query->where('role', 'landlord')->whereNotNull('landlord_verified_at'),
                    'unverified' => $query->where('role', 'landlord')->whereNull('landlord_verified_at'),
                })
                ->orderBy('role')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        abort_if(
            $user->getKey() === $request->user()->getKey(),
            409,
            'You cannot change your own account role.',
        );

        $role = $request->validated('role');
        if ($user->role === 'admin' && $role !== 'admin') {
            abort_if(
                User::query()->where('role', 'admin')->count() <= 1,
                409,
                'The last administrator account cannot be demoted.',
            );
        }

        abort_if(
            $role === 'admin' && $user->isSuspended(),
            409,
            __('Restore this account before making it an admin.'),
        );

        $attributes = ['role' => $role];
        if ($role !== 'landlord' || $user->role !== 'landlord') {
            $attributes['landlord_verified_at'] = null;
        }

        $user->update($attributes);

        if ($user->wasChanged('role')) {
            $user->notifications()->delete();
        }

        return back(fallback: route('admin.users.index'))
            ->with('status', 'User role updated.');
    }

    public function unverifyLandlord(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'landlord', 404);

        DB::transaction(function () use ($request, $user): void {
            $user->update(['landlord_verified_at' => null]);
            $user->verifications()->where('status', 'approved')->update([
                'status' => 'revoked',
                'revoked_by' => $request->user()->getKey(),
                'revoked_at' => now(),
            ]);
        });

        return back(fallback: route('admin.users.index'))
            ->with('status', 'Landlord verification removed.');
    }
}

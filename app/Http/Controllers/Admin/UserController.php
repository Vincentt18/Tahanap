<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()
                ->orderBy('role')
                ->orderBy('name')
                ->paginate(15),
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

        $attributes = ['role' => $role];
        if ($role !== 'landlord' || $user->role !== 'landlord') {
            $attributes['landlord_verified_at'] = null;
        }

        $user->update($attributes);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'User role updated.');
    }

    public function verifyLandlord(User $user): RedirectResponse
    {
        abort_unless($user->role === 'landlord', 404);

        $user->update(['landlord_verified_at' => now()]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Landlord verified.');
    }

    public function unverifyLandlord(User $user): RedirectResponse
    {
        abort_unless($user->role === 'landlord', 404);

        $user->update(['landlord_verified_at' => null]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', 'Landlord verification removed.');
    }
}

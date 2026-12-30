<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuspendUserRequest;
use App\Models\User;
use App\Services\AccountSuspension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserSuspensionController extends Controller
{
    public function __construct(private AccountSuspension $accountSuspension) {}

    public function store(SuspendUserRequest $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'admin', 409, __('Admin accounts cannot be suspended. Change the role first.'));
        abort_if($user->isSuspended(), 409, __('This account is already suspended.'));

        $this->accountSuspension->suspend($user, $request->user(), $request->validated('suspension_reason'));

        return back(fallback: route('admin.users.index'))->with('status', 'Account suspended.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isSuspended(), 409, __('This account is not suspended.'));

        $this->accountSuspension->restore($user, $request->user());

        return back(fallback: route('admin.users.index'))->with('status', 'Account restored.');
    }
}

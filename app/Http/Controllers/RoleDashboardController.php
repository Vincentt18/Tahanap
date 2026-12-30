<?php

namespace App\Http\Controllers;

use App\Services\DashboardSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleDashboardController extends Controller
{
    public function __invoke(Request $request, DashboardSummary $dashboardSummary): View
    {
        $user = $request->user();
        $roleTitle = match ($user->role) {
            'tenant' => 'Tenant account',
            'landlord' => 'Landlord account',
            'admin' => 'Admin account',
            default => abort(403),
        };

        return view('dashboard', [
            'user' => $user,
            'roleTitle' => $roleTitle,
            ...$dashboardSummary->for($user),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $route = match ($request->user()->role) {
            'tenant' => 'tenant.dashboard',
            'landlord' => 'landlord.dashboard',
            'admin' => 'admin.dashboard',
            default => abort(403),
        };

        return redirect()->route($route);
    }
}

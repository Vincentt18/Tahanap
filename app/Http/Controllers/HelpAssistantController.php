<?php

namespace App\Http\Controllers;

use App\Services\HelpAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HelpAssistantController extends Controller
{
    /**
     * The help window loads this the first time someone opens it. It differs by language and role, so it is not stored.
     */
    public function __invoke(Request $request, HelpAssistant $helpAssistant): JsonResponse
    {
        return response()
            ->json($helpAssistant->for($request->user()))
            ->header('Cache-Control', 'no-store, private');
    }
}

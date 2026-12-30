<?php

namespace App\Http\Controllers;

use App\Services\PersonalData;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PersonalDataController extends Controller
{
    /**
     * Download everything the account holds as one page that opens in any browser.
     */
    public function __invoke(Request $request, PersonalData $personalData): Response
    {
        $request->validateWithBag('dataDownload', [
            'download_password' => ['required', 'current_password'],
        ], attributes: ['download_password' => __('password')]);

        return response()
            ->view('profile.personal-data', ['user' => $request->user(), 'sections' => $personalData->for($request->user())])
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="tahanap-data-'.today()->toDateString().'.html"')
            ->header('Cache-Control', 'no-store, private');
    }
}

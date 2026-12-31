<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FailedEmails;
use Illuminate\Http\RedirectResponse;

class FailedEmailController extends Controller
{
    public function __invoke(FailedEmails $failedEmails): RedirectResponse
    {
        $count = $failedEmails->sendAgain();

        return back()->with('status', $count > 0 ? 'The emails are being sent again.' : 'There are no emails to send again.');
    }
}

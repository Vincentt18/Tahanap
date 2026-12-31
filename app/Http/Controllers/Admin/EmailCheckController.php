<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\EmailCheck;
use App\Services\EmailHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailCheckController extends Controller
{
    /**
     * Send one email now. The warning disappears by itself when an email is sent.
     */
    public function __invoke(Request $request, EmailHealth $emailHealth): RedirectResponse
    {
        try {
            $request->user()->notifyNow(new EmailCheck);
        } catch (TransportExceptionInterface $exception) {
            $emailHealth->noteFailure($exception);

            return back()->withErrors(['email_check' => __('The test email could not be sent.')]);
        }

        return back()->with('status', 'Test email sent. Check your inbox to make sure that it arrived.');
    }
}

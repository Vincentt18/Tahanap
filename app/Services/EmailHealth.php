<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Remembers that emails cannot be sent, so admins see it on the site. An email about broken email would not arrive.
 */
class EmailHealth
{
    private const string CACHE_KEY = 'email-health:problem';

    /**
     * This must never throw, because it runs while another error is being handled.
     */
    public function noteFailure(Throwable $exception): void
    {
        try {
            $problem = $exception instanceof TransportExceptionInterface ? $this->problemIn($exception->getMessage()) : null;

            if ($problem !== null) {
                Cache::forever(self::CACHE_KEY, $problem);
            }
        } catch (Throwable) {
            return;
        }
    }

    public function noteSuccess(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            return;
        }
    }

    /**
     * What an admin should know about sending emails, or null when nothing is wrong.
     */
    public function warning(): ?string
    {
        if ($this->isTurnedOff()) {
            return __('Emails are turned off, so new users cannot confirm their address. Fill in the MAIL settings in the .env file.');
        }

        return match (Cache::get(self::CACHE_KEY)) {
            'password' => __('The mail server did not accept the email username or password. Check the MAIL settings in the .env file. For Gmail, create a new app password.'),
            'limit' => __('The email account reached its sending limit. It usually works again within a day.'),
            'connection' => __('The mail server could not be reached or refused an email. Check the MAIL settings in the .env file.'),
            default => null,
        };
    }

    public function isTurnedOff(): bool
    {
        return app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true);
    }

    /**
     * The mail server's own text can name an account, so only the kind of problem is kept.
     */
    private function problemIn(string $message): ?string
    {
        return match (true) {
            // One wrong address says nothing about the other emails.
            preg_match('/\b5\.1\.\d+\b/', $message) === 1 => null,
            Str::contains($message, ['5.4.5', 'limit exceeded', 'quota'], ignoreCase: true) => 'limit',
            Str::contains($message, ['authenticat', 'code "535"', '5.7.8', '5.7.9'], ignoreCase: true) => 'password',
            default => 'connection',
        };
    }
}

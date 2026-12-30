<?php

namespace App\Services;

use App\Notifications\ErrorOccurred;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

class ErrorAlert
{
    private const int REPEAT_AFTER_MINUTES = 15;

    /**
     * Email the site owner about a reported error. This must never throw, because it runs
     * while another error is being handled.
     */
    public function send(Throwable $exception): void
    {
        $email = config('app.error_alert_email');

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            if (! $this->isFirstRecently($exception)) {
                return;
            }

            Notification::route('mail', $email)->notifyNow(new ErrorOccurred(
                type: $exception::class,
                description: $this->describe($exception),
                location: Str::after($exception->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$exception->getLine(),
                source: app()->runningInConsole() && ! app()->runningUnitTests() ? 'console' : request()->method().' /'.ltrim(request()->path(), '/'),
            ));
        } catch (Throwable $alertFailure) {
            Log::error('An error alert could not be sent.', ['reason' => $alertFailure->getMessage()]);
        }
    }

    private function isFirstRecently(Throwable $exception): bool
    {
        $key = 'error-alert:'.hash('xxh128', $exception::class.$exception->getFile().$exception->getLine());
        $expiresAt = now()->addMinutes(self::REPEAT_AFTER_MINUTES);

        try {
            return Cache::add($key, true, $expiresAt);
        } catch (Throwable) {
            return Cache::store('file')->add($key, true, $expiresAt);
        }
    }

    /**
     * Query errors include submitted values, so only the database's own message is used.
     */
    private function describe(Throwable $exception): string
    {
        $message = $exception instanceof QueryException
            ? (string) $exception->getPrevious()?->getMessage()
            : $exception->getMessage();

        return Str::limit($message, 300);
    }
}

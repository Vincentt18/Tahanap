<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureTwoStepSignIn;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetLocale;
use App\Services\EmailHealth;
use App\Services\ErrorAlert;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AddSecurityHeaders::class);
        $middleware->authenticateSessions();
        // InfinityFree's browser check adds “i” to addresses, which would break the links in verification emails.
        $middleware->validateSignatures(except: ['i']);
        $middleware->web(append: [SetLocale::class, EnsureAccountIsActive::class, EnsureTwoStepSignIn::class]);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(fn (Throwable $exception) => app(EmailHealth::class)->noteFailure($exception));
        $exceptions->report(fn (Throwable $exception) => app(ErrorAlert::class)->send($exception));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

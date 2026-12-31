<?php

namespace App\Http\Middleware;

use App\Services\TwoStepSignIn;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoStepSignIn
{
    public function __construct(private TwoStepSignIn $twoStepSignIn) {}

    /**
     * Keep admins out of every page until they enter the code from their phone, unless they turned this off.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->role !== 'admin'
            || $user->hasTurnedOffTwoStepSignIn()
            || $request->routeIs('two-step.*', 'logout', 'language.update')
            || $this->twoStepSignIn->hasPassed($request->session(), $user)) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403);

        return redirect()->guest(route($user->hasTwoStepSignIn() ? 'two-step.challenge' : 'two-step.setup'));
    }
}

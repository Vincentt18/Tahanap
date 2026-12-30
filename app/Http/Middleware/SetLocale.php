<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @var array<string, string>
     */
    public const array LANGUAGES = [
        'en' => 'English',
        'fil' => 'Filipino',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('locale');

        if (is_string($locale) && array_key_exists($locale, self::LANGUAGES)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}

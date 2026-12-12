<?php

namespace App\Http\Middleware;

use App\Support\Display;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** The person's saved language, else the one picked on this device, else the default. */
class SetLocale
{
    public const COOKIE = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->preferences->locale ?? $request->cookie(self::COOKIE);

        App::setLocale(in_array($locale, Display::LOCALES, true) ? $locale : config('app.locale'));

        return $next($request);
    }
}

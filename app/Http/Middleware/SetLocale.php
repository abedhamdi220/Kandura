<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Resolve a supported locale for every request so long-lived workers
     * cannot leak a previous customer's locale into the next request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = config('app.supported_locales', ['en', 'ar']);

        if (!is_array($supportedLocales) || $supportedLocales === []) {
            $supportedLocales = ['en', 'ar'];
        }

        $defaultLocale = (string) config('app.locale', 'en');

        if (!in_array($defaultLocale, $supportedLocales, true)) {
            $defaultLocale = (string) reset($supportedLocales);
        }

        $locale = $defaultLocale;

        if ($request->is('api/*')) {
            $preferredLocale = $request->getPreferredLanguage($supportedLocales);

            if (in_array($preferredLocale, $supportedLocales, true)) {
                $locale = $preferredLocale;
            }
        } elseif ($request->hasSession()) {
            $sessionLocale = $request->session()->get('locale');

            if (in_array($sessionLocale, $supportedLocales, true)) {
                $locale = $sessionLocale;
            }
        }

        App::setLocale($locale);

        return $next($request);
    }
}

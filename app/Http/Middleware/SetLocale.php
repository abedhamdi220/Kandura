<?php

namespace App\\Http\\Middleware;

use Closure;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\App;
use Symfony\\Component\\HttpFoundation\\Response;

class SetLocale
{
    /**
     * Apply the browser-selected locale to API requests and preserve the
     * session-selected locale for traditional web requests.
     *
     * @param  \\Closure(\\Illuminate\\Http\\Request): (\\Symfony\\Component\\HttpFoundation\\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = config('app.supported_locales', ['en', 'ar']);

        if (!is_array($supportedLocales) || $supportedLocales === []) {
            $supportedLocales = ['en', 'ar'];
        }

        if ($request->is('api/*')) {
            $preferredLocale = $request->getPreferredLanguage($supportedLocales);
            $locale = in_array($preferredLocale, $supportedLocales, true)
                ? $preferredLocale
                : (string) config('app.locale', 'en');

            App::setLocale($locale);
        } elseif ($request->hasSession()) {
            $sessionLocale = $request->session()->get('locale');

            if (in_array($sessionLocale, $supportedLocales, true)) {
                App::setLocale($sessionLocale);
            }
        }

        return $next($request);
    }
}

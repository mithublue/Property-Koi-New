<?php

namespace App\Http\Middleware;

use App\Services\LocalizationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = LocalizationService::determineLocale($request);
        LocalizationService::applyLocale($locale);

        // Keep session updated
        if ($request->hasSession() && $request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        // Share with all Blade views
        $details = LocalizationService::getLocaleDetails($locale);
        $supported = LocalizationService::getSupportedLocales();

        View::share('current_locale', $locale);
        View::share('current_locale_details', $details);
        View::share('supported_locales', $supported);
        View::share('is_en', $locale === 'en');
        View::share('is_bn', $locale === 'bn');

        $response = $next($request);

        // Ensure persistence cookie is queued / set on response
        $cookieName = config('localization.cookie_name', 'propertykoi_locale');

        // If response already explicitly set the localization cookie (e.g. LocaleController), preserve it
        if (isset($response->headers)) {
            foreach ($response->headers->getCookies() as $queuedCookie) {
                if ($queuedCookie->getName() === $cookieName) {
                    return $response;
                }
            }
        }

        $cookieDays = (int) config('localization.cookie_lifetime_days', 365);
        $existingCookie = $request->cookie($cookieName);

        if ($existingCookie !== $locale && method_exists($response, 'withCookie')) {
            // Lifetime in minutes: 365 * 24 * 60 = 525,600 minutes
            // httpOnly: false so client-side JavaScript / localStorage can synchronize
            $cookie = cookie(
                $cookieName,
                $locale,
                $cookieDays * 24 * 60,
                '/',
                null,
                $request->secure(),
                false,
                false,
                'Lax'
            );
            $response->withCookie($cookie);
        }

        return $response;
    }
}

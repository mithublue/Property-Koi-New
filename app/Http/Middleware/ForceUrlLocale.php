<?php

namespace App\Http\Middleware;

use App\Services\LocalizationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * International pages: the URL decides the language (/turkey = bn, /en/turkey = en),
 * so search engines index both versions. Does not change the visitor's saved preference.
 */
class ForceUrlLocale
{
    public function handle(Request $request, Closure $next, string $locale = 'bn'): Response
    {
        LocalizationService::applyLocale($locale);

        View::share('current_locale', $locale);
        View::share('current_locale_details', LocalizationService::getLocaleDetails($locale));
        View::share('is_en', $locale === 'en');
        View::share('is_bn', $locale === 'bn');
        View::share('url_locale_mode', true);

        return $next($request);
    }
}

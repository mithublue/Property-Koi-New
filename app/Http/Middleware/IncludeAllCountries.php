<?php

namespace App\Http\Middleware;

use App\Models\Scopes\CountryScope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets admin / API requests see properties of every country (BD, TR, MY).
 * Runs before route model binding (see bootstrap/app.php priority list) and always resets afterwards.
 */
class IncludeAllCountries
{
    public function handle(Request $request, Closure $next): Response
    {
        CountryScope::includeAllCountries();

        try {
            return $next($request);
        } finally {
            CountryScope::includeAllCountries(false);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\LocalizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LocaleController extends Controller
{
    /**
     * Switch active language and redirect back.
     */
    public function switch(Request $request, string $locale): RedirectResponse
    {
        $targetLocale = strtolower(trim($locale));

        if (!LocalizationService::isValidLocale($targetLocale)) {
            $targetLocale = LocalizationService::getDefaultLocale();
        }

        LocalizationService::applyLocale($targetLocale);

        if ($request->hasSession()) {
            $request->session()->put('locale', $targetLocale);
        }

        // If user is logged in and users table supports it
        if (Auth::check()) {
            $user = Auth::user();
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'preferred_locale')) {
                $user->preferred_locale = $targetLocale;
                $user->save();
            }
        }

        $cookieName = config('localization.cookie_name', 'propertykoi_locale');
        $cookieDays = (int) config('localization.cookie_lifetime_days', 365);

        $cookie = cookie(
            $cookieName,
            $targetLocale,
            $cookieDays * 24 * 60,
            '/',
            null,
            $request->secure(),
            false,
            false,
            'Lax'
        );

        $returnUrl = $request->query('return_to');
        if (!empty($returnUrl) && filter_var($returnUrl, FILTER_VALIDATE_URL)) {
            $parsedHost = parse_url($returnUrl, PHP_URL_HOST);
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            // Ensure redirect stays within current host
            if ($parsedHost === $appHost || $parsedHost === $request->getHost()) {
                return redirect()->to($returnUrl)->withCookie($cookie);
            }
        }

        return redirect()->back()->withCookie($cookie);
    }

    /**
     * Switch language via JSON API.
     */
    public function apiSetLocale(Request $request): JsonResponse
    {
        $targetLocale = strtolower(trim((string) $request->input('locale', '')));

        if (!LocalizationService::isValidLocale($targetLocale)) {
            return response()->json([
                'success' => false,
                'message' => 'Unsupported locale',
                'supported' => array_keys(LocalizationService::getSupportedLocales()),
            ], 422);
        }

        LocalizationService::applyLocale($targetLocale);

        if ($request->hasSession()) {
            $request->session()->put('locale', $targetLocale);
        }

        if (Auth::check()) {
            $user = Auth::user();
            if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'preferred_locale')) {
                $user->preferred_locale = $targetLocale;
                $user->save();
            }
        }

        $cookieName = config('localization.cookie_name', 'propertykoi_locale');
        $cookieDays = (int) config('localization.cookie_lifetime_days', 365);

        $cookie = cookie(
            $cookieName,
            $targetLocale,
            $cookieDays * 24 * 60,
            '/',
            null,
            $request->secure(),
            false,
            false,
            'Lax'
        );

        return response()->json([
            'success' => true,
            'locale' => $targetLocale,
            'details' => LocalizationService::getLocaleDetails($targetLocale),
        ])->withCookie($cookie);
    }
}

<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class LocalizationService
{
    /**
     * Get all registered supported locales.
     *
     * @return array<string, array>
     */
    public static function getSupportedLocales(): array
    {
        return config('localization.supported_locales', [
            'bn' => ['code' => 'bn', 'name' => 'বাংলা', 'native' => 'বাংলা', 'flag' => '🇧🇩', 'dir' => 'ltr'],
            'en' => ['code' => 'en', 'name' => 'English', 'native' => 'English', 'flag' => '🇬🇧', 'dir' => 'ltr'],
        ]);
    }

    /**
     * Check if a given locale code is supported.
     */
    public static function isValidLocale(?string $locale): bool
    {
        if (empty($locale)) {
            return false;
        }

        $supported = self::getSupportedLocales();
        return array_key_exists(strtolower(trim($locale)), $supported);
    }

    /**
     * Get the default application locale.
     */
    public static function getDefaultLocale(): string
    {
        return config('localization.default_locale', 'bn');
    }

    /**
     * Get the fallback locale.
     */
    public static function getFallbackLocale(): string
    {
        return config('localization.fallback_locale', 'en');
    }

    /**
     * Detect country code from reverse proxies, Cloudflare, CDN, or GeoIP headers.
     */
    public static function detectCountryCode(Request $request): ?string
    {
        $headers = [
            'CF-IPCountry',
            'X-Country-Code',
            'CloudFront-Viewer-Country',
            'X-GeoIP-Country',
            'X-AppEngine-Country',
        ];

        foreach ($headers as $header) {
            $val = $request->header($header);
            if (!empty($val) && is_string($val) && strlen($val) === 2 && strtoupper($val) !== 'XX' && strtoupper($val) !== 'T1') {
                return strtoupper(trim($val));
            }
        }

        return null;
    }

    /**
     * Detect default language based on visitor's geographic location.
     * Visitors from Bangladesh (BD) get Bengali ('bn').
     * International visitors, NRBs abroad, expatriates get English ('en').
     */
    public static function detectLocaleFromLocation(Request $request): string
    {
        $country = self::detectCountryCode($request);

        if (!empty($country)) {
            $countryMap = config('localization.country_locale_map', ['BD' => 'bn']);
            if (isset($countryMap[$country])) {
                return $countryMap[$country];
            }

            // Visitor is outside Bangladesh (NRBs, Diaspora, Expatriates)
            return config('localization.international_default_locale', 'en');
        }

        // When country is not determined (localhost, internal proxy, or standard request), default to primary locale ('bn')
        return self::getDefaultLocale();
    }

    /**
     * Determine the active locale using the strict precedence:
     * 1. Explicit request query (?lang=en)
     * 2. Browser cookie (user explicitly chosen previously, synced with localStorage)
     * 3. Session ('locale')
     * 4. User profile preference (if logged in)
     * 5. Geographic Location (BD -> bn, Non-BD -> en)
     * 6. Fallback default
     */
    public static function determineLocale(Request $request): string
    {
        // 0. Explicit route parameter (e.g. /locale/en)
        $routeLocale = $request->route('locale');
        if (self::isValidLocale($routeLocale)) {
            return strtolower(trim($routeLocale));
        }

        // 1. Explicit request query parameter
        $queryLang = $request->query('lang');
        if (self::isValidLocale($queryLang)) {
            return strtolower(trim($queryLang));
        }

        // 2. Cookie preference (matches localStorage)
        $cookieName = config('localization.cookie_name', 'propertykoi_locale');
        $cookieLang = $request->cookie($cookieName);
        if (self::isValidLocale($cookieLang)) {
            return strtolower(trim($cookieLang));
        }

        // 3. Session preference
        if ($request->hasSession() && $request->session()->has('locale')) {
            $sessionLang = $request->session()->get('locale');
            if (self::isValidLocale($sessionLang)) {
                return strtolower(trim($sessionLang));
            }
        }

        // 4. Authenticated user preference
        if (Auth::check()) {
            $user = Auth::user();
            if (!empty($user->preferred_locale) && self::isValidLocale($user->preferred_locale)) {
                return strtolower(trim($user->preferred_locale));
            }
        }

        // 5. Geographic location detection
        return self::detectLocaleFromLocation($request);
    }

    /**
     * Set the application locale.
     */
    public static function applyLocale(string $locale): void
    {
        if (!self::isValidLocale($locale)) {
            $locale = self::getDefaultLocale();
        }

        App::setLocale($locale);

        $details = self::getLocaleDetails($locale);
        $regional = $details['regional'] ?? ($locale === 'bn' ? 'bn_BD' : 'en_US');

        try {
            Carbon::setLocale($locale);
            setlocale(LC_TIME, $regional . '.utf8', $regional, $locale);
        } catch (\Throwable $e) {
            // Ignore OS locale failure
        }
    }

    /**
     * Get details for a specific locale.
     */
    public static function getLocaleDetails(?string $code = null): array
    {
        $code = $code ?: App::getLocale();
        $supported = self::getSupportedLocales();

        return $supported[$code] ?? $supported[self::getDefaultLocale()] ?? [
            'code'   => $code,
            'name'   => $code,
            'native' => $code,
            'flag'   => '🌐',
            'dir'    => 'ltr',
        ];
    }
}

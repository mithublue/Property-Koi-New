<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Reads config/markets.php and the admin "go live" switch per market.
 *
 * A market is public when setting `market_live_{code}` is true (falls back to config `is_live`).
 * Before that, only logged-in admins can preview its pages (and pages are noindex).
 */
class MarketService
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $countryCode): ?array
    {
        $market = config('markets.countries.' . strtoupper($countryCode));

        return $market ? array_merge($market, ['code' => strtoupper($countryCode)]) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        foreach (config('markets.countries', []) as $code => $market) {
            if (($market['slug'] ?? null) === $slug) {
                return array_merge($market, ['code' => $code]);
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public static function internationalSlugs(): array
    {
        return array_values(array_filter(array_map(
            fn (array $market): ?string => $market['slug'] ?? null,
            config('markets.countries', [])
        )));
    }

    /**
     * Country codes of international markets that are live now (for nav / cross links).
     *
     * @return array<int, string>
     */
    public static function liveCodes(): array
    {
        $codes = [];
        foreach (config('markets.countries', []) as $code => $market) {
            if (! empty($market['slug']) && self::isLive($code)) {
                $codes[] = strtoupper($code);
            }
        }

        return $codes;
    }

    public static function isLive(string $countryCode): bool
    {
        $countryCode = strtoupper($countryCode);
        $default = (bool) config("markets.countries.{$countryCode}.is_live", false);

        return Setting::isTrue('market_live_' . strtolower($countryCode), $default);
    }

    public static function canView(string $countryCode): bool
    {
        if (static::isLive($countryCode)) {
            return true;
        }

        $user = auth()->user();

        return $user !== null && method_exists($user, 'isAdmin') && ($user->isAdmin() || $user->role === 'administrator');
    }

    /**
     * Cities configured for a market, as slug => [name_bn, name_en].
     *
     * @return array<string, array{bn: string, en: string}>
     */
    public static function cities(string $countryCode): array
    {
        return config('markets.countries.' . strtoupper($countryCode) . '.cities', []);
    }
}

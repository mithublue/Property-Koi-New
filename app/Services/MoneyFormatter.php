<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Formats prices per currency.
 *
 * BDT keeps the exact legacy lakh/crore output (locked by CountryIsolationTest).
 * Foreign currencies use international grouping, plus an optional "≈ ৳" helper
 * based on the admin-set rate `fx_rate_{code}_bdt` (BDT per 1 unit).
 */
class MoneyFormatter
{
    public static function format(float $amount, string $currency = 'BDT', ?string $locale = null): string
    {
        $currency = strtoupper($currency);
        $isEn = ($locale ?? app()->getLocale()) === 'en';

        if ($amount <= 0) {
            return $isEn ? 'Negotiable' : 'আলোচনা সাপেক্ষ';
        }

        if ($currency === 'BDT') {
            return static::formatBdt($amount, $isEn);
        }

        $config = config("markets.currencies.{$currency}", ['symbol' => $currency, 'space' => true]);
        $separator = ($config['space'] ?? false) ? ' ' : '';

        return $config['symbol'] . $separator . number_format($amount, 0, '.', ',');
    }

    /**
     * Legacy Bangladesh format: ৳2.50 কোটি / ৳45.00 লাখ / ৳95,000.
     */
    public static function formatBdt(float $amount, bool $isEn): string
    {
        if ($amount >= 10000000) {
            return '৳' . number_format($amount / 10000000, 2, '.', ',') . ' ' . ($isEn ? 'Crore' : 'কোটি');
        }

        if ($amount >= 100000) {
            return '৳' . number_format($amount / 100000, 2, '.', ',') . ' ' . ($isEn ? 'Lac' : 'লাখ');
        }

        return '৳' . number_format($amount, 0, '.', ',');
    }

    /**
     * BDT per 1 unit of the currency, or null when the admin has not set a rate.
     */
    public static function rateToBdt(string $currency): ?float
    {
        $currency = strtoupper($currency);

        if ($currency === 'BDT') {
            return 1.0;
        }

        $rate = (float) Setting::get('fx_rate_' . strtolower($currency) . '_bdt', 0);

        return $rate > 0 ? $rate : null;
    }

    public static function toBdt(float $amount, string $currency): ?float
    {
        $rate = static::rateToBdt($currency);

        return $rate === null ? null : $amount * $rate;
    }

    /**
     * Convert between two currencies through BDT rates. Null when a rate is missing.
     */
    public static function convert(float $amount, string $from, string $to): ?float
    {
        $fromRate = static::rateToBdt($from);
        $toRate = static::rateToBdt($to);

        if ($fromRate === null || $toRate === null) {
            return null;
        }

        return $amount * $fromRate / $toRate;
    }

    /**
     * "≈ ৳5.40 কোটি" helper for foreign prices; null for BDT or when no rate is set.
     * Display only — never put this into JSON-LD.
     */
    public static function approximateBdt(float $amount, string $currency, ?string $locale = null): ?string
    {
        if (strtoupper($currency) === 'BDT' || $amount <= 0) {
            return null;
        }

        $bdt = static::toBdt($amount, $currency);

        if ($bdt === null) {
            return null;
        }

        return '≈ ' . static::formatBdt($bdt, ($locale ?? app()->getLocale()) === 'en');
    }
}

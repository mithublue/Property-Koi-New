<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Daily FX sync for the "≈ ৳" helpers (roadmap Phase 4).
 *
 * Source: open.er-api.com (free, no key; USD base). Stores BDT per 1 unit in settings
 * fx_rate_usd_bdt / fx_rate_try_bdt / fx_rate_myr_bdt plus fx_rates_updated_at and fx_rates_source.
 * Runs only when the admin enabled `fx_auto_sync`; manual rates in admin keep working otherwise.
 * Only public market data is requested — no user data is sent.
 */
class ExchangeRateSyncService
{
    public const ENDPOINT = 'https://open.er-api.com/v6/latest/USD';

    public const CURRENCIES = ['USD', 'TRY', 'MYR'];

    /**
     * @return array{success: bool, rates?: array<string, float>, error?: string}
     */
    public static function sync(): array
    {
        try {
            $response = Http::timeout(15)->acceptJson()->get(self::ENDPOINT);
        } catch (\Throwable $e) {
            Log::warning('FX sync failed: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }

        $rates = $response->json('rates');
        if (!$response->successful() || $response->json('result') !== 'success' || !is_array($rates) || empty($rates['BDT'])) {
            return ['success' => false, 'error' => 'Unexpected response from FX provider'];
        }

        $bdtPerUsd = (float) $rates['BDT'];
        $stored = [];

        foreach (self::CURRENCIES as $currency) {
            $perUsd = $currency === 'USD' ? 1.0 : (float) ($rates[$currency] ?? 0);
            if ($perUsd <= 0) {
                continue;
            }

            $bdtPerUnit = round($bdtPerUsd / $perUsd, 4);
            if ($bdtPerUnit <= 0) {
                continue;
            }

            Setting::set('fx_rate_' . strtolower($currency) . '_bdt', (string) $bdtPerUnit);
            $stored[$currency] = $bdtPerUnit;
        }

        if (empty($stored)) {
            return ['success' => false, 'error' => 'No usable rates'];
        }

        Setting::set('fx_rates_updated_at', now()->format('d M Y'));
        Setting::set('fx_rates_source', 'open.er-api.com (auto)');

        return ['success' => true, 'rates' => $stored];
    }

    public static function isEnabled(): bool
    {
        return Setting::isTrue('fx_auto_sync', false);
    }
}

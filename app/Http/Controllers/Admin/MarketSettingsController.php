<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketFact;
use App\Models\Setting;
use App\Services\MarketService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * International markets: go-live switch, WhatsApp per market, FX rates and sourced market facts.
 */
class MarketSettingsController extends Controller
{
    public const FX_CURRENCIES = ['USD', 'TRY', 'MYR'];

    public function index(): View
    {
        $markets = collect(config('markets.countries'))
            ->except('BD')
            ->map(fn (array $market, string $code) => array_merge($market, [
                'code' => $code,
                'is_live_now' => MarketService::isLive($code),
                'whatsapp' => Setting::get($market['whatsapp_setting'] ?? '', ''),
            ]));

        $rates = collect(self::FX_CURRENCIES)->mapWithKeys(fn (string $currency) => [
            $currency => Setting::get('fx_rate_' . strtolower($currency) . '_bdt', ''),
        ]);

        return view('admin.international.markets', [
            'markets' => $markets,
            'rates' => $rates,
            'ratesUpdatedAt' => Setting::get('fx_rates_updated_at'),
            'ratesSource' => Setting::get('fx_rates_source', 'manual'),
            'fxAutoSync' => \App\Services\ExchangeRateSyncService::isEnabled(),
            'facts' => MarketFact::orderBy('country')->orderBy('key')->get(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'live' => 'nullable|array',
            'whatsapp' => 'nullable|array',
            'whatsapp.*' => 'nullable|string|max:30',
            'rates' => 'nullable|array',
            'rates.*' => 'nullable|numeric|min:0',
            'fx_auto_sync' => 'nullable|boolean',
        ]);

        Setting::set('fx_auto_sync', $request->boolean('fx_auto_sync') ? '1' : '0');

        foreach (collect(config('markets.countries'))->except('BD') as $code => $market) {
            Setting::set('market_live_' . strtolower($code), !empty($validated['live'][$code]) ? '1' : '0');
            if (!empty($market['whatsapp_setting'])) {
                Setting::set($market['whatsapp_setting'], trim((string) ($validated['whatsapp'][$code] ?? '')));
            }
        }

        $ratesChanged = false;
        foreach (self::FX_CURRENCIES as $currency) {
            $key = 'fx_rate_' . strtolower($currency) . '_bdt';
            $new = (string) ($validated['rates'][$currency] ?? '');
            if ($new !== (string) Setting::get($key, '')) {
                Setting::set($key, $new);
                $ratesChanged = true;
            }
        }
        if ($ratesChanged) {
            Setting::set('fx_rates_updated_at', now()->format('d M Y'));
            Setting::set('fx_rates_source', 'manual');
        }

        return back()->with('success', 'মার্কেট সেটিংস সংরক্ষণ হয়েছে।');
    }

    public function syncRates(): RedirectResponse
    {
        $result = \App\Services\ExchangeRateSyncService::sync();

        return back()->with(
            $result['success'] ? 'success' : 'error',
            $result['success'] ? 'রেট আপডেট হয়েছে: ' . json_encode($result['rates']) : 'রেট আপডেট হয়নি: ' . ($result['error'] ?? '')
        );
    }

    public function storeFact(Request $request): RedirectResponse
    {
        $validated = $this->validateFact($request);

        MarketFact::updateOrCreate(
            ['country' => $validated['country'], 'key' => $validated['key']],
            $validated
        );

        return back()->with('success', 'তথ্য সংরক্ষণ হয়েছে।');
    }

    public function markFactReviewed(MarketFact $fact): RedirectResponse
    {
        \App\Services\MarketFactSourceWatcher::markReviewed($fact);

        return back()->with('success', 'ঠিক আছে — আজকের তারিখে যাচাই করা হিসেবে রাখা হলো।');
    }

    public function checkFactSources(): RedirectResponse
    {
        $result = \App\Services\MarketFactSourceWatcher::run();
        $msg = 'সোর্স চেক হলো: ' . $result['checked'] . 'টা';
        if ($result['changed']) {
            $msg .= ' — বদলেছে: ' . implode(', ', $result['changed']);
        }
        if ($result['failed']) {
            $msg .= ' — খোলা যায়নি: ' . implode(', ', $result['failed']);
        }

        return back()->with('success', $msg);
    }

    public function updateFact(Request $request, MarketFact $fact): RedirectResponse
    {
        $fact->update($this->validateFact($request));

        return back()->with('success', 'তথ্য আপডেট হয়েছে।');
    }

    public function destroyFact(MarketFact $fact): RedirectResponse
    {
        $fact->delete();

        return back()->with('success', 'তথ্য মুছে ফেলা হয়েছে।');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateFact(Request $request): array
    {
        return $request->validate([
            'country' => 'required|in:TR,MY',
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/'],
            'label_bn' => 'nullable|string|max:255',
            'label_en' => 'nullable|string|max:255',
            'value' => 'required|string|max:255',
            'value_type' => 'required|in:number,percent,money,text',
            'currency' => 'nullable|in:USD,TRY,MYR,BDT',
            'source_name' => 'nullable|string|max:255',
            'source_url' => 'nullable|url|max:500',
            'verified_at' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}

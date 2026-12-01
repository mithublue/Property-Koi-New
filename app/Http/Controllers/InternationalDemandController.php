<?php

namespace App\Http\Controllers;

use App\Models\BuyerDemand;
use App\Models\PropertyInternationalDetail;
use App\Services\BuyerDemandMatchService;
use App\Services\InternationalSeoService;
use App\Services\MarketService;
use App\Services\TelegramService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * International Chahida (roadmap Phase 2): one short, mobile-first form per market (/turkey/chahida, /en/turkey/chahida).
 * Kept separate from the BD Chahida wizard so BD flows are untouched. Saves a BuyerDemand with country = TR.
 */
class InternationalDemandController extends Controller
{
    public const BUDGET_STEPS_USD = [100000, 150000, 200000, 250000, 300000, 400000, 600000, 1000000];

    public function create(string $market): View
    {
        $marketData = $this->resolveMarket($market);
        $isEn = app()->getLocale() === 'en';
        $path = $marketData['slug'] . '/chahida';

        return view('pages.international.chahida', [
            'market' => $marketData,
            'budgetSteps' => $marketData['budget_steps'] ?? self::BUDGET_STEPS_USD,
            'seo' => [
                'title' => $isEn
                    ? 'Tell us the property you want in ' . $marketData['name']['en'] . ' — free matching | PropertyKoi'
                    : $marketData['name']['bn_in'] . ' কেমন প্রপার্টি চান জানান — ফ্রি ম্যাচিং | PropertyKoi',
                'description' => $isEn
                    ? 'Share your budget, city and goal (citizenship, residence, rental income, study). We send matching listings on WhatsApp, Telegram or email.'
                    : 'বাজেট, শহর ও উদ্দেশ্য (নাগরিকত্ব, রেসিডেন্স, ভাড়া আয়, পড়াশোনা) জানান। মিলে গেলে WhatsApp, Telegram বা ইমেইলে লিস্টিং পাঠাব।',
                'url' => InternationalSeoService::localizedUrl($path, app()->getLocale()),
                'alternates' => InternationalSeoService::hreflangAlternates($path),
                'robots' => MarketService::isLive($marketData['code']) ? 'index, follow' : 'noindex, follow',
                'geo' => ['region' => $marketData['code'], 'placename' => $marketData['name']['en']],
            ],
            'isPreview' => !MarketService::isLive($marketData['code']),
        ]);
    }

    public function store(Request $request, string $market): RedirectResponse
    {
        $marketData = $this->resolveMarket($market);
        $cityNames = collect($marketData['cities'] ?? [])->pluck('en')->all();

        $validated = $request->validate([
            'buyer_name' => 'required|string|max:191',
            'buyer_phone' => 'required|string|min:6|max:50',
            'buyer_email' => 'nullable|email|max:191',
            'buyer_country' => 'nullable|string|max:60',
            'buyer_timezone' => 'nullable|timezone:all',
            'contact_channel' => 'nullable|in:whatsapp,imo,telegram,email,phone',
            'purpose' => 'required|in:' . implode(',', PropertyInternationalDetail::PURPOSES),
            'cities' => 'nullable|array',
            'cities.*' => 'in:' . implode(',', $cityNames),
            'room_formats' => 'nullable|array',
            'room_formats.*' => 'in:' . implode(',', PropertyInternationalDetail::TURKEY_ROOM_FORMATS),
            'bedrooms' => 'nullable|array',
            'bedrooms.*' => 'integer|min:1|max:4',
            'max_budget' => 'nullable|numeric|min:0',
            'completion' => 'nullable|array',
            'completion.*' => 'in:' . implode(',', PropertyInternationalDetail::COMPLETION_STATUSES),
            'citizenship_required' => 'nullable|boolean',
            'installment_required' => 'nullable|boolean',
            'purchase_timeline' => 'nullable|in:asap,within_3_months,within_6_months,within_1_year,just_exploring',
            'notes' => 'nullable|string|max:2000',
        ], [
            'buyer_name.required' => 'নাম লিখুন। / Please enter your name.',
            'buyer_phone.required' => 'WhatsApp / ফোন নম্বর লিখুন। / Please enter your phone.',
            'purpose.required' => 'উদ্দেশ্য বেছে নিন। / Please choose your goal.',
        ]);

        $channel = $validated['contact_channel'] ?? 'whatsapp';
        $notify = array_values(array_unique(array_filter([
            !empty($validated['buyer_email']) ? 'email' : null,
            'telegram',
        ])));

        $demand = BuyerDemand::create([
            'user_id' => auth()->id(),
            'buyer_name' => $validated['buyer_name'],
            'buyer_phone' => $validated['buyer_phone'],
            'buyer_email' => $validated['buyer_email'] ?? null,
            'country' => $marketData['code'],
            'property_type' => 'flat',
            'preferred_areas' => $validated['cities'] ?? [],
            'max_budget' => $validated['max_budget'] ?? null,
            'budget_currency' => $marketData['currency'],
            'purpose' => $validated['purpose'],
            'purchase_timeline' => $validated['purchase_timeline'] ?? 'within_6_months',
            'status' => 'active',
            'notify_channels' => $notify,
            'notes' => $validated['notes'] ?? null,
            'criteria_details' => [
                'market' => $marketData['code'],
                'room_formats' => $validated['room_formats'] ?? [],
                'bedrooms' => array_map('intval', $validated['bedrooms'] ?? []),
                'completion' => $validated['completion'] ?? [],
                'citizenship_required' => $request->boolean('citizenship_required'),
                'installment_required' => $request->boolean('installment_required'),
                'buyer_country' => $validated['buyer_country'] ?? null,
                'buyer_timezone' => $validated['buyer_timezone'] ?? null,
                'contact_channel' => $channel,
                'locale' => app()->getLocale(),
            ],
        ]);

        $matches = BuyerDemandMatchService::findMatchingPropertiesForRequirement($demand);
        if (!empty($demand->buyer_email)) {
            BuyerDemandMatchService::sendDemandReceivedConfirmation($demand, $matches);
        }

        $budget = $demand->max_budget ? $demand->budget_currency . ' ' . number_format((float) $demand->max_budget) : 'যেকোনো';
        TelegramService::sendAdminAlert(
            '🌍 <b>নতুন ' . e($marketData['name']['bn']) . ' চাহিদা</b>'
            . "\nনাম: " . e($demand->buyer_name) . ' (' . e($demand->buyer_phone) . ')'
            . ($validated['buyer_country'] ?? null ? "\nদেশ: " . e($validated['buyer_country']) : '')
            . "\nউদ্দেশ্য: " . e($demand->purpose)
            . "\nবাজেট: {$budget}"
            . "\nশহর: " . e(implode(', ', $demand->preferred_areas ?: ['যেকোনো']))
            . "\nমাধ্যম: " . e($channel)
            . "\nম্যাচ: " . count($matches) . "টি\nকোড: #{$demand->requirement_code}"
        );

        return redirect()
            ->route('chahida.show', $demand->requirement_code)
            ->with('success', app()->getLocale() === 'en' ? 'Your request is saved.' : 'আপনার চাহিদা সংরক্ষিত হয়েছে।')
            ->with('just_submitted', true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function resolveMarket(string $slug): array
    {
        $market = MarketService::findBySlug($slug);
        abort_if($market === null || !MarketService::canView($market['code']), 404);

        return $market;
    }
}

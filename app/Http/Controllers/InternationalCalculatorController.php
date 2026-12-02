<?php

namespace App\Http\Controllers;

use App\Models\MarketFact;
use App\Services\InternationalSeoService;
use App\Services\MarketService;
use App\Services\MoneyFormatter;
use Illuminate\Contracts\View\View;

/**
 * Roadmap Phase 3: buying-cost and rental-yield calculators per market (/turkey/cost-calculator, /turkey/rental-yield-calculator).
 *
 * Every legal / fee number comes from market_facts (with source + verified date). A missing fact is shown as an
 * empty, editable field — the page never invents a number.
 */
class InternationalCalculatorController extends Controller
{
    /**
     * Fact keys used by the cost calculator per market, with labels and value kind.
     */
    public const COST_FACTS = [
        'TR' => [
            'tapu_fee_percent' => ['bn' => 'টাপু (দলিল) ফি', 'en' => 'Title deed (Tapu) fee', 'kind' => 'percent'],
            'valuation_report_fee_usd' => ['bn' => 'সরকারি ভ্যালুয়েশন রিপোর্ট', 'en' => 'Official valuation report', 'kind' => 'money'],
            'legal_fee_percent' => ['bn' => 'আইনজীবী ফি', 'en' => 'Lawyer fee', 'kind' => 'percent'],
            'agency_commission_percent' => ['bn' => 'এজেন্সি কমিশন', 'en' => 'Agency commission', 'kind' => 'percent'],
            'notary_translation_fee_usd' => ['bn' => 'নোটারি ও অনুবাদ', 'en' => 'Notary & translation', 'kind' => 'money'],
        ],
        'MY' => [
            'stamp_duty_percent' => ['bn' => 'স্ট্যাম্প ডিউটি (হস্তান্তর)', 'en' => 'Stamp duty (transfer)', 'kind' => 'percent'],
            'legal_fee_percent' => ['bn' => 'আইনজীবী ফি (SPA ও হস্তান্তর)', 'en' => 'Lawyer fee (SPA & transfer)', 'kind' => 'percent'],
            'state_consent_fee_myr' => ['bn' => 'স্টেট অনুমতি ফি', 'en' => 'State consent fee', 'kind' => 'money'],
            'agency_commission_percent' => ['bn' => 'এজেন্সি কমিশন', 'en' => 'Agency commission', 'kind' => 'percent'],
        ],
    ];

    public function cost(string $market): View
    {
        $marketData = $this->resolveMarket($market);
        $code = $marketData['code'];
        abort_unless(isset(self::COST_FACTS[$code]), 404);
        $isEn = app()->getLocale() === 'en';
        $path = $marketData['slug'] . '/cost-calculator';
        $costFacts = self::COST_FACTS[$code];

        // Threshold: TR citizenship minimum; MY foreign-buyer minimum price per state.
        $thresholds = [];
        if ($code === 'TR') {
            $facts = $this->factsFor($code, array_merge(array_keys($costFacts), ['citizenship_min_investment_usd']));
            if (isset($facts['citizenship_min_investment_usd'])) {
                $thresholds['all'] = $facts['citizenship_min_investment_usd'] + ['label' => $isEn ? 'Citizenship price condition' : 'নাগরিকত্বের দামের শর্ত'];
            }
        } else {
            $stateKeys = collect($marketData['cities'] ?? [])->keys()->map(fn ($slug) => 'foreign_min_price_myr_' . str_replace('-', '_', $slug))->all();
            $facts = $this->factsFor($code, array_merge(array_keys($costFacts), $stateKeys));
            foreach ($marketData['cities'] ?? [] as $slug => $names) {
                $key = 'foreign_min_price_myr_' . str_replace('-', '_', $slug);
                if (isset($facts[$key])) {
                    $thresholds[$slug] = $facts[$key] + ['label' => $isEn ? 'Foreign buyer minimum in ' . $names['en'] : $names['bn_of'] . ' বিদেশি ক্রেতার ন্যূনতম দাম'];
                }
            }
        }

        $marketNameEn = $marketData['name']['en'];
        $faqs = $code === 'TR' ? ($isEn ? [
            ['question' => 'What extra costs are there when buying property in Turkey?', 'answer' => 'Besides the price, buyers usually pay the title deed (Tapu) fee, an official valuation report, notary and translation, a lawyer and sometimes an agency commission. This calculator adds them using the latest figures we have verified, with the source shown for each.'],
            ['question' => 'Does this calculator decide citizenship eligibility?', 'answer' => 'No. It only checks the price against the current investment threshold. Final eligibility depends on the official valuation, payment proof, holding period and approval by Turkish authorities.'],
        ] : [
            ['question' => 'তুরস্কে প্রপার্টি কিনতে দামের বাইরে কী কী খরচ আছে?', 'answer' => 'দামের বাইরে সাধারণত টাপু (দলিল) ফি, সরকারি ভ্যালুয়েশন রিপোর্ট, নোটারি ও অনুবাদ, আইনজীবী এবং কখনো এজেন্সি কমিশন লাগে। এই ক্যালকুলেটর আমাদের যাচাই করা সর্বশেষ তথ্য দিয়ে হিসাব করে, প্রতিটির সোর্সসহ।'],
            ['question' => 'এই ক্যালকুলেটর কি নাগরিকত্বের যোগ্যতা ঠিক করে?', 'answer' => 'না। এটি শুধু দামকে বর্তমান বিনিয়োগ সীমার সাথে মিলিয়ে দেখায়। চূড়ান্ত যোগ্যতা সরকারি ভ্যালুয়েশন, পেমেন্টের প্রমাণ, ধরে রাখার সময় ও তুরস্ক সরকারের অনুমোদনের উপর নির্ভর করে।'],
        ]) : ($isEn ? [
            ['question' => 'What extra costs are there when a foreigner buys property in Malaysia?', 'answer' => 'Besides the price, buyers usually pay stamp duty on the transfer, lawyer fees for the Sale & Purchase Agreement and transfer, a state consent fee for the foreign purchase and sometimes an agency commission. This calculator adds them using the latest figures we have verified, with the source shown for each.'],
            ['question' => 'What is the minimum price a foreigner can pay?', 'answer' => 'Each state sets its own minimum price for foreign buyers, and some unit types are never open to foreigners. Pick the state to compare your price with the figure we have verified; your lawyer must confirm it for the exact unit.'],
        ] : [
            ['question' => 'মালয়েশিয়ায় বিদেশি হিসেবে প্রপার্টি কিনতে দামের বাইরে কী খরচ আছে?', 'answer' => 'দামের বাইরে সাধারণত হস্তান্তরের স্ট্যাম্প ডিউটি, বিক্রয় চুক্তি (SPA) ও হস্তান্তরের আইনজীবী ফি, বিদেশি ক্রয়ের স্টেট অনুমতি ফি এবং কখনো এজেন্সি কমিশন লাগে। এই ক্যালকুলেটর আমাদের যাচাই করা সর্বশেষ তথ্য দিয়ে হিসাব করে, প্রতিটির সোর্সসহ।'],
            ['question' => 'বিদেশি ক্রেতার ন্যূনতম দাম কত?', 'answer' => 'প্রতিটি স্টেট বিদেশি ক্রেতার জন্য নিজস্ব ন্যূনতম দাম ঠিক করে, আর কিছু ইউনিট কখনোই বিদেশিদের জন্য খোলা নয়। স্টেট বেছে নিয়ে আপনার দাম আমাদের যাচাই করা অঙ্কের সাথে মিলিয়ে দেখুন; নির্দিষ্ট ইউনিটের জন্য আইনজীবী নিশ্চিত করবেন।'],
        ]);

        $title = $code === 'TR'
            ? ($isEn ? 'Turkey Property Buying Cost & Citizenship Calculator (USD + BDT) | PropertyKoi' : 'তুরস্কে প্রপার্টি কেনার মোট খরচ ও নাগরিকত্ব ক্যালকুলেটর (ডলার + টাকা) | PropertyKoi')
            : ($isEn ? 'Malaysia Property Cost Calculator for Foreign Buyers (RM + BDT) | PropertyKoi' : 'মালয়েশিয়ায় বিদেশি ক্রেতার প্রপার্টি কেনার মোট খরচ ক্যালকুলেটর (রিঙ্গিত + টাকা) | PropertyKoi');
        $description = $code === 'TR'
            ? ($isEn ? 'Add title deed fee, valuation, notary, lawyer and agency costs to a Turkish property price, see the total in USD and approximate BDT, and check the citizenship price threshold.' : 'তুরস্কের প্রপার্টির দামের সাথে টাপু ফি, ভ্যালুয়েশন, নোটারি, আইনজীবী ও এজেন্সি খরচ যোগ করে ডলার ও আনুমানিক টাকায় মোট খরচ এবং নাগরিকত্বের দামের শর্ত দেখুন।')
            : ($isEn ? 'Add stamp duty, lawyer, state consent and agency costs to a Malaysian property price, see the total in RM and approximate BDT, and compare with the state minimum price for foreigners.' : 'মালয়েশিয়ার প্রপার্টির দামের সাথে স্ট্যাম্প ডিউটি, আইনজীবী, স্টেট অনুমতি ও এজেন্সি খরচ যোগ করে রিঙ্গিত ও আনুমানিক টাকায় মোট খরচ এবং স্টেটের বিদেশি ক্রেতার ন্যূনতম দামের সাথে তুলনা দেখুন।');

        return view('pages.international.cost-calculator', [
            'market' => $marketData,
            'facts' => $facts,
            'costFacts' => $costFacts,
            'thresholds' => $thresholds,
            'rates' => $this->rates(),
            'faqs' => $faqs,
            'seo' => $this->seo($marketData, $path, $faqs, $title, $description),
            'isPreview' => !MarketService::isLive($code),
        ]);
    }

    public function rentalYield(string $market): View
    {
        $marketData = $this->resolveMarket($market);
        $isEn = app()->getLocale() === 'en';
        $path = $marketData['slug'] . '/rental-yield-calculator';

        $faqs = $isEn ? [
            ['question' => 'What is a good rental yield?', 'answer' => 'Gross yield is yearly rent divided by price. Net yield subtracts building fees, property tax, management and empty months. Compare net yields between cities, and remember currency changes also affect your return in BDT.'],
        ] : [
            ['question' => 'ভাড়া থেকে রিটার্ন (Rental yield) কীভাবে হিসাব হয়?', 'answer' => 'গ্রস ইল্ড = বছরের ভাড়া ÷ দাম। নেট ইল্ডে বিল্ডিং চার্জ, প্রপার্টি ট্যাক্স, ম্যানেজমেন্ট ও খালি থাকার মাস বাদ দেওয়া হয়। শহরভেদে নেট ইল্ড তুলনা করুন, আর মনে রাখবেন মুদ্রার দাম বদলালে টাকায় আপনার আয়ও বদলায়।'],
        ];

        return view('pages.international.rental-yield-calculator', [
            'market' => $marketData,
            'facts' => $this->factsFor($marketData['code'], ['annual_property_tax_percent']),
            'rates' => $this->rates(),
            'faqs' => $faqs,
            'seo' => $this->seo($marketData, $path, $faqs,
                $isEn ? 'Rental Yield Calculator for ' . $marketData['name']['en'] . ' Property (' . $marketData['currency'] . ' + BDT) | PropertyKoi' : $marketData['name']['bn_of'] . ' প্রপার্টির ভাড়া আয় (Rental Yield) ক্যালকুলেটর | PropertyKoi',
                $isEn ? 'Calculate gross and net rental yield, yearly income in ' . $marketData['currency'] . ' and approximate BDT, and payback years for an apartment in ' . $marketData['name']['en'] . '.' : $marketData['name']['bn_in'] . ' ফ্ল্যাট কিনে ভাড়া দিলে গ্রস ও নেট রিটার্ন, ডলার ও টাকায় বছরের আয় এবং কত বছরে টাকা উঠবে তা হিসাব করুন।'),
            'isPreview' => !MarketService::isLive($marketData['code']),
        ]);
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, array{value: string, source_name: ?string, source_url: ?string, verified_at: ?string, stale: bool}>
     */
    protected function factsFor(string $country, array $keys): array
    {
        return MarketFact::where('country', $country)
            ->whereIn('key', $keys)
            ->get()
            ->mapWithKeys(fn (MarketFact $fact) => [$fact->key => [
                'value' => $fact->value,
                'source_name' => $fact->source_name,
                'source_url' => $fact->source_url,
                'verified_at' => optional($fact->verified_at)->format('d M Y'),
                'stale' => $fact->isStale(),
            ]])
            ->all();
    }

    /**
     * @return array<string, float|null>
     */
    protected function rates(): array
    {
        return [
            'USD' => MoneyFormatter::rateToBdt('USD'),
            'TRY' => MoneyFormatter::rateToBdt('TRY'),
            'MYR' => MoneyFormatter::rateToBdt('MYR'),
        ];
    }

    /**
     * @param  array<string, mixed>  $marketData
     * @param  array<int, array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    protected function seo(array $marketData, string $path, array $faqs, string $title, string $description): array
    {
        $url = InternationalSeoService::localizedUrl($path, app()->getLocale());
        $faqSchema = InternationalSeoService::faqSchema($faqs);
        unset($faqSchema['@context']);

        return [
            'title' => $title,
            'description' => $description,
            'url' => $url,
            'alternates' => InternationalSeoService::hreflangAlternates($path),
            'robots' => MarketService::isLive($marketData['code']) ? 'index, follow, max-snippet:-1' : 'noindex, follow',
            'geo' => ['region' => $marketData['code'], 'placename' => $marketData['name']['en']],
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebApplication',
                        'name' => $title,
                        'url' => $url,
                        'applicationCategory' => 'FinanceApplication',
                        'operatingSystem' => 'Any',
                        'inLanguage' => app()->getLocale(),
                        'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => $marketData['currency']],
                    ],
                    $faqSchema,
                ],
            ],
        ];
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

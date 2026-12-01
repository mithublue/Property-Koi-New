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
     * Fact keys used by the cost calculator, with labels and value kind.
     */
    public const COST_FACTS = [
        'tapu_fee_percent' => ['bn' => 'টাপু (দলিল) ফি', 'en' => 'Title deed (Tapu) fee', 'kind' => 'percent'],
        'valuation_report_fee_usd' => ['bn' => 'সরকারি ভ্যালুয়েশন রিপোর্ট', 'en' => 'Official valuation report', 'kind' => 'money'],
        'legal_fee_percent' => ['bn' => 'আইনজীবী ফি', 'en' => 'Lawyer fee', 'kind' => 'percent'],
        'agency_commission_percent' => ['bn' => 'এজেন্সি কমিশন', 'en' => 'Agency commission', 'kind' => 'percent'],
        'notary_translation_fee_usd' => ['bn' => 'নোটারি ও অনুবাদ', 'en' => 'Notary & translation', 'kind' => 'money'],
    ];

    public function cost(string $market): View
    {
        $marketData = $this->resolveMarket($market);
        abort_unless($marketData['code'] === 'TR', 404);
        $isEn = app()->getLocale() === 'en';
        $path = $marketData['slug'] . '/cost-calculator';

        $facts = $this->factsFor($marketData['code'], array_merge(array_keys(self::COST_FACTS), ['citizenship_min_investment_usd']));

        $faqs = $isEn ? [
            ['question' => 'What extra costs are there when buying property in Turkey?', 'answer' => 'Besides the price, buyers usually pay the title deed (Tapu) fee, an official valuation report, notary and translation, a lawyer and sometimes an agency commission. This calculator adds them using the latest figures we have verified, with the source shown for each.'],
            ['question' => 'Does this calculator decide citizenship eligibility?', 'answer' => 'No. It only checks the price against the current investment threshold. Final eligibility depends on the official valuation, payment proof, holding period and approval by Turkish authorities.'],
        ] : [
            ['question' => 'তুরস্কে প্রপার্টি কিনতে দামের বাইরে কী কী খরচ আছে?', 'answer' => 'দামের বাইরে সাধারণত টাপু (দলিল) ফি, সরকারি ভ্যালুয়েশন রিপোর্ট, নোটারি ও অনুবাদ, আইনজীবী এবং কখনো এজেন্সি কমিশন লাগে। এই ক্যালকুলেটর আমাদের যাচাই করা সর্বশেষ তথ্য দিয়ে হিসাব করে, প্রতিটির সোর্সসহ।'],
            ['question' => 'এই ক্যালকুলেটর কি নাগরিকত্বের যোগ্যতা ঠিক করে?', 'answer' => 'না। এটি শুধু দামকে বর্তমান বিনিয়োগ সীমার সাথে মিলিয়ে দেখায়। চূড়ান্ত যোগ্যতা সরকারি ভ্যালুয়েশন, পেমেন্টের প্রমাণ, ধরে রাখার সময় ও তুরস্ক সরকারের অনুমোদনের উপর নির্ভর করে।'],
        ];

        return view('pages.international.cost-calculator', [
            'market' => $marketData,
            'facts' => $facts,
            'costFacts' => self::COST_FACTS,
            'rates' => $this->rates(),
            'faqs' => $faqs,
            'seo' => $this->seo($marketData, $path, $faqs,
                $isEn ? 'Turkey Property Buying Cost & Citizenship Calculator (USD + BDT) | PropertyKoi' : 'তুরস্কে প্রপার্টি কেনার মোট খরচ ও নাগরিকত্ব ক্যালকুলেটর (ডলার + টাকা) | PropertyKoi',
                $isEn ? 'Add title deed fee, valuation, notary, lawyer and agency costs to a Turkish property price, see the total in USD and approximate BDT, and check the citizenship price threshold.' : 'তুরস্কের প্রপার্টির দামের সাথে টাপু ফি, ভ্যালুয়েশন, নোটারি, আইনজীবী ও এজেন্সি খরচ যোগ করে ডলার ও আনুমানিক টাকায় মোট খরচ এবং নাগরিকত্বের দামের শর্ত দেখুন।'),
            'isPreview' => !MarketService::isLive($marketData['code']),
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
                $isEn ? 'Rental Yield Calculator for ' . $marketData['name']['en'] . ' Property (USD + BDT) | PropertyKoi' : $marketData['name']['bn_of'] . ' প্রপার্টির ভাড়া আয় (Rental Yield) ক্যালকুলেটর | PropertyKoi',
                $isEn ? 'Calculate gross and net rental yield, yearly income in USD and approximate BDT, and payback years for an apartment in ' . $marketData['name']['en'] . '.' : $marketData['name']['bn_in'] . ' ফ্ল্যাট কিনে ভাড়া দিলে গ্রস ও নেট রিটার্ন, ডলার ও টাকায় বছরের আয় এবং কত বছরে টাকা উঠবে তা হিসাব করুন।'),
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
                        'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'USD'],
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

<?php

namespace App\Http\Controllers;

use App\Models\Guide;
use App\Models\Lead;
use App\Models\MarketFact;
use App\Models\Property;
use App\Models\PropertyInternationalDetail;
use App\Models\Setting;
use App\Services\InternationalSeoService;
use App\Services\MarketService;
use App\Services\TelegramService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Public Turkey / Malaysia pages (roadmap Phase 1).
 *
 * URLs: /{market}, /{market}/{city}, /{market}/property/{slug}; English under /en/...
 */
class InternationalPropertyController extends Controller
{
    public const PER_PAGE = 12;

    public function hub(Request $request, string $market): View
    {
        $marketData = $this->resolveMarket($market);

        return $this->renderListing($request, $marketData, null);
    }

    public function city(Request $request, string $market, string $city): View
    {
        $marketData = $this->resolveMarket($market);
        abort_unless(array_key_exists($city, $marketData['cities'] ?? []), 404);

        return $this->renderListing($request, $marketData, $city);
    }

    /**
     * Guide hub for a market: /turkey/guides (guides with market = TR, published only).
     */
    public function guides(string $market): View
    {
        $marketData = $this->resolveMarket($market);
        $isEn = app()->getLocale() === 'en';
        $path = $marketData['slug'] . '/guides';

        $guides = Guide::published()
            ->where('market', $marketData['code'])
            ->orderByDesc('is_featured')
            ->latest('updated_at')
            ->get();

        $breadcrumbs = [
            ['name' => $isEn ? 'Home' : 'হোম', 'url' => url('/')],
            ['name' => $marketData['name'][$isEn ? 'en' : 'bn'], 'url' => InternationalSeoService::localizedUrl($marketData['slug'], app()->getLocale())],
            ['name' => $isEn ? 'Guides' : 'গাইড', 'url' => InternationalSeoService::localizedUrl($path, app()->getLocale())],
        ];

        $itemList = [
            '@type' => 'ItemList',
            'itemListElement' => $guides->values()->map(fn (Guide $guide, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'url' => route('guides.show', $guide->slug),
                'name' => $guide->title,
            ])->all(),
        ];

        return view('pages.international.guides', [
            'market' => $marketData,
            'guides' => $guides,
            'breadcrumbs' => $breadcrumbs,
            'seo' => [
                'title' => $isEn
                    ? 'Buying Property in ' . $marketData['name']['en'] . ': Guides for Bangladeshis & NRBs | PropertyKoi'
                    : $marketData['name']['bn_in'] . ' প্রপার্টি কেনার গাইড — বাংলাদেশি ও প্রবাসীদের জন্য | PropertyKoi',
                'description' => $isEn
                    ? 'Step-by-step guides on buying property in ' . $marketData['name']['en'] . ': process, title deed checks, room formats, cities, costs and safe payments.'
                    : $marketData['name']['bn_in'] . ' প্রপার্টি কেনার ধাপ, দলিল যাচাই, রুম ফরম্যাট, শহর বাছাই, খরচ ও নিরাপদ পেমেন্ট নিয়ে বাংলায় গাইড।',
                'url' => InternationalSeoService::localizedUrl($path, app()->getLocale()),
                'alternates' => InternationalSeoService::hreflangAlternates($path),
                'robots' => MarketService::isLive($marketData['code']) && $guides->isNotEmpty() ? 'index, follow' : 'noindex, follow',
                'geo' => ['region' => $marketData['code'], 'placename' => $marketData['name']['en']],
                'schema' => [
                    '@context' => 'https://schema.org',
                    '@graph' => [
                        $this->withoutContext(InternationalSeoService::breadcrumbSchema($breadcrumbs)),
                        $itemList,
                    ],
                ],
            ],
            'isPreview' => !MarketService::isLive($marketData['code']),
        ]);
    }

    public function show(string $market, string $slug): View
    {
        $marketData = $this->resolveMarket($market);
        $isEn = app()->getLocale() === 'en';

        $property = Property::inCountry($marketData['code'])
            ->with(['internationalDetail', 'media'])
            ->where('slug', $slug)
            ->where('status', 'live')
            ->firstOrFail();

        $detail = $property->internationalDetail ?? new PropertyInternationalDetail();
        $citySlug = Str::slug((string) $detail->city);
        $cityName = $marketData['cities'][$citySlug][$isEn ? 'en' : 'bn'] ?? $detail->city;
        $cityNameOf = $isEn ? $cityName : ($marketData['cities'][$citySlug]['bn_of'] ?? $cityName);
        $marketName = $marketData['name'][$isEn ? 'en' : 'bn'];
        $path = $marketData['slug'] . '/property/' . $property->slug;
        $canonical = InternationalSeoService::localizedUrl($path, app()->getLocale());

        $faqs = $this->listingFaqs($property, $detail, $marketData, $isEn);
        $breadcrumbs = array_values(array_filter([
            ['name' => $isEn ? 'Home' : 'হোম', 'url' => url('/')],
            ['name' => $marketName, 'url' => InternationalSeoService::localizedUrl($marketData['slug'], app()->getLocale())],
            isset($marketData['cities'][$citySlug])
                ? ['name' => $cityName, 'url' => InternationalSeoService::localizedUrl($marketData['slug'] . '/' . $citySlug, app()->getLocale())]
                : null,
            ['name' => $property->title, 'url' => $canonical],
        ]));

        $priceLabel = $property->formatted_price;
        $description = Str::limit(trim(implode(' · ', array_filter([
            $detail->room_format,
            $detail->size_net_sqm ? $detail->size_net_sqm . ' m²' : null,
            trim(($detail->district ? $detail->district . ', ' : '') . $cityName),
            ($detail->price_is_starting_from ? ($isEn ? 'from ' : 'শুরু ') : '') . $priceLabel,
            $detail->citizenship_eligible ? ($isEn ? 'citizenship eligible' : 'নাগরিকত্ব যোগ্য') : null,
            $detail->has_installment ? ($isEn ? 'installments' : 'কিস্তি সুবিধা') : null,
        ]))) . '. ' . strip_tags((string) $property->description), 158);

        $seo = [
            'title' => $property->title . ' | ' . $priceLabel . ' — ' . $cityName . ', ' . $marketName . ' | PropertyKoi',
            'description' => $description,
            'url' => $canonical,
            'image' => $property->cover_url,
            'robots' => $this->robotsFor($marketData, true),
            'alternates' => InternationalSeoService::hreflangAlternates($path),
            'geo' => ['region' => $marketData['code'], 'placename' => $cityName . ', ' . $marketName],
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $this->withoutContext(InternationalSeoService::listingSchema($property, $canonical)),
                    $this->withoutContext(InternationalSeoService::breadcrumbSchema($breadcrumbs)),
                    $this->withoutContext(InternationalSeoService::faqSchema($faqs)),
                ],
            ],
        ];

        $similar = Property::inCountry($marketData['code'])
            ->with(['internationalDetail', 'media'])
            ->where('status', 'live')
            ->whereKeyNot($property->id)
            ->whereHas('internationalDetail', fn (Builder $q) => $q->where('city', $detail->city))
            ->latest()
            ->limit(3)
            ->get();

        return view('pages.international.show', [
            'seo' => $seo,
            'market' => $marketData,
            'property' => $property,
            'detail' => $detail,
            'cityName' => $cityName,
            'cityNameOf' => $cityNameOf,
            'citySlug' => $citySlug,
            'marketName' => $marketName,
            'breadcrumbs' => $breadcrumbs,
            'faqs' => $faqs,
            'similar' => $similar,
            'whatsappNumber' => $this->whatsappNumber($marketData),
            'secondaryPrice' => $this->secondaryPrice($property, $marketData),
            'isPreview' => !MarketService::isLive($marketData['code']),
        ]);
    }

    public function inquiry(Request $request, string $market, string $slug): JsonResponse|RedirectResponse
    {
        $marketData = $this->resolveMarket($market);

        $property = Property::inCountry($marketData['code'])
            ->where('slug', $slug)
            ->where('status', 'live')
            ->firstOrFail();

        $validated = $request->validate([
            'buyer_name' => 'required|string|max:191',
            'buyer_phone' => 'required|string|max:50',
            'buyer_email' => 'nullable|email|max:191',
            'buyer_country' => 'nullable|string|max:60',
            'buyer_timezone' => 'nullable|timezone:all',
            'purpose' => 'nullable|in:' . implode(',', PropertyInternationalDetail::PURPOSES),
            'contact_channel' => 'nullable|in:whatsapp,imo,zoom,google_meet,phone',
            'enquiry_type' => 'nullable|in:visit_request,more_info',
            'preferred_call_local' => 'nullable|date',
            'message' => 'nullable|string|max:2000',
        ], [
            'buyer_name.required' => 'আপনার নাম লিখুন। / Please enter your name.',
            'buyer_phone.required' => 'WhatsApp / ফোন নম্বর লিখুন। / Please enter your phone.',
        ]);

        $buyerTimezone = $validated['buyer_timezone'] ?? 'Asia/Dhaka';
        $preferredCallAt = !empty($validated['preferred_call_local'])
            ? CarbonImmutable::parse($validated['preferred_call_local'], $buyerTimezone)->utc()
            : null;

        $lead = Lead::create([
            'lead_code' => 'INTL-' . strtoupper(Str::random(6)),
            'property_id' => $property->id,
            'user_id' => auth()->id(),
            'buyer_name' => $validated['buyer_name'],
            'buyer_phone' => $validated['buyer_phone'],
            'buyer_email' => $validated['buyer_email'] ?? null,
            'buyer_country' => $validated['buyer_country'] ?? null,
            'buyer_timezone' => $buyerTimezone,
            'purpose' => $validated['purpose'] ?? null,
            'contact_channel' => $validated['contact_channel'] ?? 'whatsapp',
            'enquiry_type' => $validated['enquiry_type'] ?? 'more_info',
            'preferred_call_at' => $preferredCallAt,
            'message' => $validated['message'] ?? null,
            'stage' => 'new',
            'source_channel' => 'intl_' . strtolower($marketData['code']),
        ]);

        $timeNote = $preferredCallAt
            ? "\nসময়: " . $preferredCallAt->setTimezone($buyerTimezone)->format('d M, h:i A') . " ({$buyerTimezone})"
                . ' | ঢাকা: ' . $preferredCallAt->setTimezone('Asia/Dhaka')->format('d M, h:i A')
                . ' | ' . $marketData['name']['en'] . ': ' . $preferredCallAt->setTimezone($marketData['timezone'])->format('h:i A')
            : '';

        TelegramService::sendAdminAlert(
            '🌍 <b>' . e($marketData['name']['en']) . ' ইনকোয়ারি</b>'
            . ($lead->enquiry_type === 'visit_request' ? ' (🎥 ভিডিও ট্যুর)' : '')
            . "\nপ্রপার্টি: " . e($property->title)
            . "\nগ্রাহক: " . e($lead->buyer_name) . ' (' . e($lead->buyer_phone) . ')'
            . ($lead->buyer_country ? "\nদেশ: " . e($lead->buyer_country) : '')
            . ($lead->purpose ? "\nউদ্দেশ্য: " . e($lead->purpose) : '')
            . ($lead->contact_channel ? "\nমাধ্যম: " . e($lead->contact_channel) : '')
            . $timeNote
        );

        $message = app()->getLocale() === 'en'
            ? 'Thank you! Our team will contact you on ' . ucfirst(str_replace('_', ' ', $lead->contact_channel)) . ' soon.'
            : 'ধন্যবাদ! আমাদের টিম শীঘ্রই ' . ucfirst(str_replace('_', ' ', $lead->contact_channel)) . '-এ আপনার সাথে যোগাযোগ করবে।';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'lead_code' => $lead->lead_code]);
        }

        return back()->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $marketData
     */
    protected function renderListing(Request $request, array $marketData, ?string $citySlug): View
    {
        $isEn = app()->getLocale() === 'en';
        $code = $marketData['code'];
        $cities = $marketData['cities'] ?? [];

        $filters = $request->validate([
            'rooms' => 'nullable|string|max:10',
            'max_price' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:' . implode(',', PropertyInternationalDetail::COMPLETION_STATUSES),
            'citizenship' => 'nullable|boolean',
            'installment' => 'nullable|boolean',
            'sort' => 'nullable|in:newest,price_asc,price_desc',
        ]);

        $baseQuery = Property::inCountry($code)->where('status', 'live')->whereHas('internationalDetail');

        $query = (clone $baseQuery)
            ->with(['internationalDetail', 'media'])
            ->whereHas('internationalDetail', function (Builder $q) use ($filters, $citySlug, $cities) {
                if ($citySlug) {
                    $q->where('city', $cities[$citySlug]['en']);
                }
                if (!empty($filters['rooms'])) {
                    $q->where('room_format', $filters['rooms']);
                }
                if (!empty($filters['max_price'])) {
                    $q->where('price', '<=', $filters['max_price']);
                }
                if (!empty($filters['status'])) {
                    $q->where('completion_status', $filters['status']);
                }
                if (!empty($filters['citizenship'])) {
                    $q->where('citizenship_eligible', true);
                }
                if (!empty($filters['installment'])) {
                    $q->where('has_installment', true);
                }
            });

        $sort = $filters['sort'] ?? 'newest';
        if ($sort === 'newest') {
            $query->latest();
        } else {
            $query->orderBy(
                PropertyInternationalDetail::select('price')->whereColumn('property_international_details.property_id', 'properties.id')->limit(1),
                $sort === 'price_asc' ? 'asc' : 'desc'
            );
        }

        $properties = $query->paginate(self::PER_PAGE)->withQueryString();

        $cityCounts = PropertyInternationalDetail::query()
            ->whereIn('property_id', (clone $baseQuery)->select('properties.id'))
            ->selectRaw('city, count(*) as total')
            ->groupBy('city')
            ->pluck('total', 'city');

        $guides = Guide::published()
            ->where(function (Builder $q) use ($marketData) {
                $q->where('market', $marketData['code'])
                    ->orWhere('title', 'like', '%' . $marketData['name']['en'] . '%')
                    ->orWhere('title', 'like', '%' . $marketData['name']['bn'] . '%');
            })
            ->latest('updated_at')
            ->limit(4)
            ->get();

        $marketName = $marketData['name'][$isEn ? 'en' : 'bn'];
        $cityName = $citySlug ? $cities[$citySlug][$isEn ? 'en' : 'bn'] : null;
        $path = $marketData['slug'] . ($citySlug ? '/' . $citySlug : '');
        $canonical = InternationalSeoService::localizedUrl($path, app()->getLocale());
        $hasFilters = count(array_filter($filters)) > 0 || $request->integer('page') > 1;
        $liveCount = $citySlug ? (int) ($cityCounts[$cities[$citySlug]['en']] ?? 0) : (int) $cityCounts->sum();
        $indexable = InternationalSeoService::shouldIndexHub($liveCount, $guides->count()) && !$hasFilters;

        $faqs = $this->hubFaqs($marketData, $isEn);
        $breadcrumbs = array_values(array_filter([
            ['name' => $isEn ? 'Home' : 'হোম', 'url' => url('/')],
            ['name' => $marketName, 'url' => InternationalSeoService::localizedUrl($marketData['slug'], app()->getLocale())],
            $citySlug ? ['name' => $cityName, 'url' => $canonical] : null,
        ]));

        $placeSource = $citySlug ? $cities[$citySlug] : $marketData['name'];
        $place = $cityName ? $cityName . ', ' . $marketName : $marketName;
        $placeIn = $isEn ? 'in ' . $place : $placeSource['bn_in'] . ($citySlug ? ' (' . $marketName . ')' : '');
        $placeOf = $isEn ? $place : $placeSource['bn_of'];
        $seo = [
            'title' => $isEn
                ? "Property for Sale {$placeIn} for Bangladeshis & NRBs | PropertyKoi"
                : "{$placeIn} ফ্ল্যাট ও প্রপার্টি কিনুন — বাংলাদেশি ও প্রবাসীদের জন্য | PropertyKoi",
            'description' => $isEn
                ? "Apartments and villas {$placeIn} with prices in USD and approximate BDT, citizenship and installment options, live video tours and Bangla support for Bangladeshi and NRB buyers."
                : "{$placeIn} অ্যাপার্টমেন্ট ও ভিলা — ডলারে দাম ও আনুমানিক টাকায় হিসাব, নাগরিকত্ব ও কিস্তি সুবিধার তথ্য, লাইভ ভিডিও ট্যুর এবং বাংলায় সহায়তা।",
            'keywords' => $isEn
                ? "property {$placeIn}, buy flat in {$marketData['name']['en']} from Bangladesh, {$marketData['name']['en']} citizenship by investment, NRB property {$marketData['name']['en']}"
                : "{$placeIn} ফ্ল্যাট, {$marketData['name']['bn_in']} প্রপার্টি কেনা, {$marketData['name']['bn_of']} নাগরিকত্ব, প্রবাসী বিনিয়োগ, property in {$marketData['name']['en']}",
            'url' => $canonical,
            'robots' => $indexable && MarketService::isLive($code)
                ? 'index, follow, max-image-preview:large, max-snippet:-1'
                : 'noindex, follow',
            'alternates' => InternationalSeoService::hreflangAlternates($path),
            'geo' => ['region' => $code, 'placename' => $place],
            'schema' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'CollectionPage',
                        'name' => $isEn ? "Property {$placeIn}" : "{$placeIn} প্রপার্টি",
                        'url' => $canonical,
                        'inLanguage' => $isEn ? 'en' : 'bn',
                        'about' => ['@type' => 'Place', 'name' => $place],
                        'numberOfItems' => $properties->total(),
                    ],
                    $this->withoutContext(InternationalSeoService::breadcrumbSchema($breadcrumbs)),
                    $this->withoutContext(InternationalSeoService::faqSchema($faqs)),
                ],
            ],
        ];

        return view('pages.international.hub', [
            'seo' => $seo,
            'market' => $marketData,
            'marketName' => $marketName,
            'cities' => $cities,
            'citySlug' => $citySlug,
            'cityName' => $cityName,
            'placeIn' => $placeIn,
            'placeOf' => $placeOf,
            'cityCounts' => $cityCounts,
            'properties' => $properties,
            'filters' => $filters,
            'guides' => $guides,
            'faqs' => $faqs,
            'breadcrumbs' => $breadcrumbs,
            'whatsappNumber' => $this->whatsappNumber($marketData),
            'isPreview' => !MarketService::isLive($code),
        ]);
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

    /**
     * @param  array<string, mixed>  $marketData
     */
    protected function robotsFor(array $marketData, bool $indexable): string
    {
        return $indexable && MarketService::isLive($marketData['code'])
            ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'
            : 'noindex, follow';
    }

    /**
     * @param  array<string, mixed>  $marketData
     */
    protected function whatsappNumber(array $marketData): string
    {
        $raw = Setting::get($marketData['whatsapp_setting'] ?? '', '')
            ?: Setting::get('adm_admin_whatsapp_number', Setting::get('admin_whatsapp_number', '01672646242'));

        $digits = preg_replace('/\D+/', '', (string) $raw);

        return str_starts_with($digits, '0') ? '88' . $digits : $digits;
    }

    /**
     * Price in the market's second display currency (e.g. ₺ for Turkey), when FX rates are set.
     *
     * @param  array<string, mixed>  $marketData
     */
    protected function secondaryPrice(Property $property, array $marketData): ?string
    {
        $secondary = $marketData['display_currencies'][1] ?? null;
        $currency = $property->currency ?: $marketData['currency'];

        if (!$secondary || $secondary === $currency || $property->raw_price <= 0) {
            return null;
        }

        $converted = \App\Services\MoneyFormatter::convert($property->raw_price, $currency, $secondary);

        return $converted === null ? null : '≈ ' . \App\Services\MoneyFormatter::format($converted, $secondary);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    protected function withoutContext(array $schema): array
    {
        unset($schema['@context']);

        return $schema;
    }

    /**
     * Answer-first FAQ for the market hub. Numbers come only from market_facts (never hard-coded).
     *
     * @param  array<string, mixed>  $marketData
     * @return array<int, array{question: string, answer: string}>
     */
    protected function hubFaqs(array $marketData, bool $isEn): array
    {
        $code = $marketData['code'];
        $citizenshipMin = MarketFact::valueFor($code, 'citizenship_min_investment_usd');
        $citizenshipLine = $citizenshipMin
            ? ($isEn
                ? 'The current minimum for citizenship by property investment is USD ' . number_format((float) $citizenshipMin) . ', plus other conditions such as a holding period and an official valuation.'
                : 'বর্তমানে প্রপার্টি বিনিয়োগে নাগরিকত্বের ন্যূনতম সীমা USD ' . number_format((float) $citizenshipMin) . ', সাথে নির্দিষ্ট সময় ধরে রাখা ও সরকারি ভ্যালুয়েশনের মতো শর্ত প্রযোজ্য।')
            : ($isEn
                ? 'Citizenship requires a minimum investment amount set by the Turkish government plus conditions such as a holding period; ask us for the latest figure.'
                : 'নাগরিকত্বের জন্য তুরস্ক সরকার নির্ধারিত ন্যূনতম বিনিয়োগ ও নির্দিষ্ট সময় ধরে রাখার মতো শর্ত আছে; সর্বশেষ অঙ্ক জানতে আমাদের জিজ্ঞেস করুন।');

        if ($code !== 'TR') {
            return [];
        }

        return $isEn ? [
            [
                'question' => 'Can a Bangladeshi buy property in Turkey?',
                'answer' => 'Yes. Foreign nationals, including Bangladeshis, can buy apartments and villas in most parts of Turkey in their own name; military and security zones are excluded. Ownership is registered on a title deed (Tapu). Payment must come through legal banking channels.',
            ],
            [
                'question' => 'Can I get Turkish citizenship by buying a flat?',
                'answer' => $citizenshipLine . ' Not every listing qualifies; listings marked "Citizenship eligible" meet the price requirement, but final approval is decided by Turkish authorities.',
            ],
            [
                'question' => 'Can I see the property without travelling?',
                'answer' => 'Yes. Book a live video tour on WhatsApp, IMO, Zoom or Google Meet at a time that suits your time zone. Our partner walks through the apartment and answers questions live.',
            ],
            [
                'question' => 'How do I send money from Bangladesh?',
                'answer' => 'Bangladesh residents face Bangladesh Bank limits on sending money abroad for property. Most buyers are NRBs paying from their foreign income. Always confirm the legal route with your bank and a lawyer before paying.',
            ],
        ] : [
            [
                'question' => 'বাংলাদেশি হিসেবে কি তুরস্কে প্রপার্টি কেনা যায়?',
                'answer' => 'হ্যাঁ। বাংলাদেশিসহ বিদেশি নাগরিকরা তুরস্কের বেশিরভাগ এলাকায় নিজের নামে ফ্ল্যাট ও ভিলা কিনতে পারেন; সামরিক ও নিরাপত্তা এলাকা বাদে। মালিকানা টাপু (Tapu) দলিলে রেজিস্ট্রি হয়। টাকা অবশ্যই বৈধ ব্যাংকিং চ্যানেলে পাঠাতে হবে।',
            ],
            [
                'question' => 'ফ্ল্যাট কিনলে কি তুরস্কের নাগরিকত্ব পাওয়া যায়?',
                'answer' => $citizenshipLine . ' সব লিস্টিং যোগ্য নয়; "নাগরিকত্ব যোগ্য" চিহ্নিত লিস্টিং দামের শর্ত পূরণ করে, তবে চূড়ান্ত অনুমোদন তুরস্ক সরকারের।',
            ],
            [
                'question' => 'না গিয়েই কি প্রপার্টি দেখা যায়?',
                'answer' => 'হ্যাঁ। আপনার সুবিধামতো সময়ে WhatsApp, IMO, Zoom বা Google Meet-এ লাইভ ভিডিও ট্যুর বুক করুন। আমাদের পার্টনার সরাসরি ফ্ল্যাট ঘুরিয়ে দেখাবেন ও প্রশ্নের উত্তর দেবেন।',
            ],
            [
                'question' => 'বাংলাদেশ থেকে টাকা কীভাবে পাঠাবো?',
                'answer' => 'বাংলাদেশে বসবাসকারীদের জন্য বিদেশে প্রপার্টি কিনতে টাকা পাঠানোয় বাংলাদেশ ব্যাংকের সীমাবদ্ধতা আছে। বেশিরভাগ ক্রেতা প্রবাসী, যারা বিদেশের আয় থেকে পেমেন্ট করেন। পেমেন্টের আগে অবশ্যই ব্যাংক ও আইনজীবীর কাছে বৈধ পদ্ধতি নিশ্চিত করুন।',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $marketData
     * @return array<int, array{question: string, answer: string}>
     */
    protected function listingFaqs(Property $property, PropertyInternationalDetail $detail, array $marketData, bool $isEn): array
    {
        $faqs = [];

        $faqs[] = $isEn
            ? [
                'question' => 'Does this property qualify for citizenship?',
                'answer' => $detail->citizenship_eligible
                    ? 'This listing is marked citizenship eligible because its price meets the current investment threshold. Final approval depends on Turkish authorities, the official valuation and the holding conditions.'
                    : 'This listing is not marked citizenship eligible. You can still buy it for living, rental income or a residence permit application, or combine purchases; ask us for options.',
            ]
            : [
                'question' => 'এই প্রপার্টি কিনলে কি নাগরিকত্বের আবেদন করা যাবে?',
                'answer' => $detail->citizenship_eligible
                    ? 'এই লিস্টিং "নাগরিকত্ব যোগ্য" চিহ্নিত, কারণ এর দাম বর্তমান বিনিয়োগ সীমা পূরণ করে। চূড়ান্ত অনুমোদন তুরস্ক সরকার, সরকারি ভ্যালুয়েশন ও ধরে রাখার শর্তের উপর নির্ভর করে।'
                    : 'এই লিস্টিং নাগরিকত্ব যোগ্য হিসেবে চিহ্নিত নয়। বসবাস, ভাড়া আয় বা রেসিডেন্স পারমিটের জন্য কিনতে পারেন, অথবা একাধিক প্রপার্টি মিলিয়ে কেনার উপায় জানতে আমাদের জিজ্ঞেস করুন।',
            ];

        if ($detail->room_format) {
            $faqs[] = $isEn
                ? ['question' => "What does {$detail->room_format} mean?", 'answer' => "In Turkey, {$detail->room_format} means " . $detail->roomFormatExplained(true) . '. Kitchen and bathrooms are not counted in this format.']
                : ['question' => "{$detail->room_format} মানে কী?", 'answer' => "তুরস্কে {$detail->room_format} মানে " . $detail->roomFormatExplained(false) . '। রান্নাঘর ও বাথরুম এই হিসাবে ধরা হয় না।'];
        }

        $faqs[] = $isEn
            ? ['question' => 'Can I pay in installments?', 'answer' => $detail->has_installment ? 'Yes. ' . ($detail->installment_note ?: 'The developer offers an installment plan; ask us for the schedule.') : 'This listing is sold with full payment. Ask us for similar listings with installment plans.']
            : ['question' => 'কিস্তিতে কি পেমেন্ট করা যাবে?', 'answer' => $detail->has_installment ? 'হ্যাঁ। ' . ($detail->installment_note ?: 'ডেভেলপার কিস্তি সুবিধা দিচ্ছেন; সময়সূচি জানতে আমাদের জিজ্ঞেস করুন।') : 'এই লিস্টিং পুরো পেমেন্টে বিক্রি হচ্ছে। কিস্তি সুবিধাসহ একই ধরনের লিস্টিং জানতে আমাদের জিজ্ঞেস করুন।'];

        return $faqs;
    }
}

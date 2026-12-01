@extends('layouts.app')

@section('content')
@php
    $isEnglish = app()->getLocale() === 'en';
    $t = fn (string $bn, string $en): string => $isEnglish ? $en : $bn;
    $localePrefix = $isEnglish ? 'en' : 'bn';
    $place = $cityName ?: $marketName;
    $whatsappText = rawurlencode($isEnglish
        ? "Hi PropertyKoi, I'm interested in property in {$place}."
        : "আসসালামু আলাইকুম, {$placeIn} প্রপার্টি নিয়ে জানতে চাই।");
    $completionOptions = [
        'ready' => $t('রেডি', 'Ready'),
        'under_construction' => $t('নির্মাণাধীন', 'Under construction'),
        'off_plan' => $t('অফ-প্ল্যান', 'Off-plan'),
    ];
    $steps = $isEnglish ? [
        ['Shortlist online', 'Compare listings with prices in USD and approximate BDT.'],
        ['Live video tour', 'See the flat on WhatsApp / Zoom at a time that suits your time zone.'],
        ['Check documents', 'An independent lawyer checks the title deed and the developer.'],
        ['Pay legally', 'Pay through banking channels; get your tax number and bank account in Turkey.'],
        ['Title deed (Tapu)', 'Ownership is registered in your name; apply for residence or citizenship if eligible.'],
    ] : [
        ['অনলাইনে বাছাই', 'ডলারে দাম ও আনুমানিক টাকায় হিসাব দেখে লিস্টিং তুলনা করুন।'],
        ['লাইভ ভিডিও ট্যুর', 'আপনার দেশের সময় অনুযায়ী WhatsApp / Zoom-এ ফ্ল্যাট দেখুন।'],
        ['কাগজ যাচাই', 'স্বাধীন আইনজীবী দিয়ে দলিল ও ডেভেলপার যাচাই করুন।'],
        ['বৈধ পেমেন্ট', 'ব্যাংকিং চ্যানেলে পেমেন্ট; তুরস্কে ট্যাক্স নম্বর ও ব্যাংক অ্যাকাউন্ট খোলা।'],
        ['টাপু (দলিল)', 'আপনার নামে মালিকানা রেজিস্ট্রি; যোগ্য হলে রেসিডেন্স বা নাগরিকত্বের আবেদন।'],
    ];
@endphp

<div class="bg-slate-50 pb-24 md:pb-12">
    @if($isPreview)
        <div class="bg-amber-500 text-amber-950 text-center text-xs font-bold py-2 px-4">
            👁 {{ $t('প্রিভিউ — এই পেজ এখনো পাবলিক নয় (শুধু অ্যাডমিন দেখছেন, noindex)', 'Preview — not public yet (admins only, noindex)') }}
        </div>
    @endif

    {{-- Hero: answer-first (AEO) --}}
    <section class="bg-gradient-to-br from-rose-50 via-white to-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-4 pt-5 pb-8 sm:pt-6 sm:pb-10">
            <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-4">
                <ol class="flex flex-wrap items-center gap-1">
                    @foreach($breadcrumbs as $crumb)
                        <li class="flex items-center gap-1">
                            @if(!$loop->last)
                                <a href="{{ $crumb['url'] }}" class="hover:text-rose-700">{{ $crumb['name'] }}</a><span aria-hidden="true">›</span>
                            @else
                                <span class="text-slate-700 font-semibold" aria-current="page">{{ $crumb['name'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>

            <div class="flex flex-wrap items-center gap-2 mb-3">
                <x-market-flag :code="$market['code']" class="w-9 h-6" />
                <a href="{{ $isEnglish ? \App\Services\InternationalSeoService::localizedUrl($market['slug'] . ($citySlug ? '/' . $citySlug : ''), 'bn') : \App\Services\InternationalSeoService::localizedUrl($market['slug'] . ($citySlug ? '/' . $citySlug : ''), 'en') }}"
                   class="ml-auto text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-white hover:border-rose-400 text-slate-700" hreflang="{{ $isEnglish ? 'bn' : 'en' }}">
                    {{ $isEnglish ? 'বাংলায় দেখুন' : 'Read in English' }}
                </a>
            </div>

            <h1 class="text-2xl sm:text-4xl font-extrabold text-slate-900 leading-tight">
                {{ $isEnglish ? "Property {$placeIn} for Bangladeshi & NRB buyers" : "{$placeIn} ফ্ল্যাট ও প্রপার্টি — বাংলাদেশি ও প্রবাসীদের জন্য" }}
            </h1>

            <p class="mt-3 max-w-3xl text-base sm:text-lg text-slate-700 leading-relaxed">
                @if($isEnglish)
                    Yes — Bangladeshis can buy apartments and villas in most of Turkey in their own name, registered on a title deed (Tapu).
                    Browse listings with prices in USD and approximate BDT, see which ones are citizenship-eligible or offer installments,
                    and book a free live video tour with Bangla support at a time that suits your time zone.
                @else
                    হ্যাঁ — বাংলাদেশিরা তুরস্কের বেশিরভাগ এলাকায় নিজের নামে ফ্ল্যাট ও ভিলা কিনতে পারেন, মালিকানা রেজিস্ট্রি হয় টাপু (Tapu) দলিলে।
                    এখানে ডলারে দাম ও আনুমানিক টাকায় হিসাব, কোনগুলো নাগরিকত্ব যোগ্য বা কিস্তিতে পাওয়া যায় তা দেখুন,
                    এবং আপনার সুবিধামতো সময়ে বাংলায় সহায়তাসহ ফ্রি লাইভ ভিডিও ট্যুর বুক করুন।
                @endif
            </p>

            <ul class="mt-4 flex flex-wrap gap-2 text-xs sm:text-sm font-semibold text-slate-700">
                <li class="px-3 py-1.5 rounded-full bg-white border border-slate-200">💵 {{ $t('ডলারে দাম + ≈ টাকা', 'USD price + ≈ BDT') }}</li>
                <li class="px-3 py-1.5 rounded-full bg-white border border-slate-200">🎥 {{ $t('লাইভ ভিডিও ট্যুর', 'Live video tours') }}</li>
                <li class="px-3 py-1.5 rounded-full bg-white border border-slate-200">🗣 {{ $t('বাংলায় সহায়তা', 'Bangla support') }}</li>
                <li class="px-3 py-1.5 rounded-full bg-white border border-slate-200">🤝 {{ $t('পার্টনার ডেভেলপার', 'Partner developers') }}</li>
            </ul>

            <div class="mt-5 flex flex-col sm:flex-row gap-2">
                <a href="https://wa.me/{{ $whatsappNumber }}?text={{ $whatsappText }}" target="_blank" rel="noopener"
                   class="min-h-12 inline-flex items-center justify-center gap-2 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm">
                    <span aria-hidden="true">💬</span>{{ $t('WhatsApp-এ কথা বলুন', 'Chat on WhatsApp') }}
                </a>
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $localePrefix) }}" class="min-h-12 inline-flex items-center justify-center gap-2 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm shadow-sm">
                    📝 {{ $t('আপনার চাহিদা জানান', 'Tell us what you need') }}
                </a>
                <a href="#listings" class="min-h-12 inline-flex items-center justify-center gap-2 px-5 rounded-xl bg-white border border-slate-300 hover:border-rose-400 text-slate-800 font-bold text-sm">
                    {{ $t('লিস্টিং দেখুন', 'See listings') }} <span aria-hidden="true">↓</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Cities --}}
    <section class="max-w-6xl mx-auto px-4 mt-6" aria-labelledby="cities-heading">
        <h2 id="cities-heading" class="sr-only">{{ $t('শহর', 'Cities') }}</h2>
        <div class="flex gap-2 overflow-x-auto pb-2 -mx-4 px-4 snap-x">
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'], $localePrefix) }}"
               class="snap-start shrink-0 min-h-10 inline-flex items-center px-4 rounded-full text-sm font-semibold border {{ !$citySlug ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:border-rose-400' }}">
                {{ $t('সব শহর', 'All cities') }} <span class="ml-1.5 text-xs opacity-70">{{ $cityCounts->sum() }}</span>
            </a>
            @foreach($cities as $slug => $names)
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/' . $slug, $localePrefix) }}"
                   class="snap-start shrink-0 min-h-10 inline-flex items-center px-4 rounded-full text-sm font-semibold border {{ $citySlug === $slug ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:border-rose-400' }}">
                    {{ $names[$isEnglish ? 'en' : 'bn'] }} <span class="ml-1.5 text-xs opacity-70">{{ (int) ($cityCounts[$names['en']] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Filters + listings --}}
    <section id="listings" class="max-w-6xl mx-auto px-4 mt-4 scroll-mt-20" aria-labelledby="listings-heading">
        <form method="GET" class="bg-white border border-slate-200 rounded-2xl p-3 sm:p-4 grid grid-cols-2 md:grid-cols-6 gap-2 items-end" x-data>
            <div>
                <label for="f-rooms" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ $t('রুম', 'Rooms') }}</label>
                <select id="f-rooms" name="rooms" class="w-full min-h-11 px-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">{{ $t('যেকোনো', 'Any') }}</option>
                    @foreach(\App\Models\PropertyInternationalDetail::TURKEY_ROOM_FORMATS as $format)
                        <option value="{{ $format }}" @selected(($filters['rooms'] ?? '') === $format)>{{ $format }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-budget" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ $t('সর্বোচ্চ বাজেট (USD)', 'Max budget (USD)') }}</label>
                <select id="f-budget" name="max_price" class="w-full min-h-11 px-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">{{ $t('যেকোনো', 'Any') }}</option>
                    @foreach([100000, 150000, 250000, 400000, 600000, 1000000] as $budget)
                        <option value="{{ $budget }}" @selected((int) ($filters['max_price'] ?? 0) === $budget)>${{ number_format($budget) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-status" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ $t('অবস্থা', 'Status') }}</label>
                <select id="f-status" name="status" class="w-full min-h-11 px-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="">{{ $t('যেকোনো', 'Any') }}</option>
                    @foreach($completionOptions as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-sort" class="block text-[11px] font-semibold text-slate-600 mb-1">{{ $t('সাজান', 'Sort') }}</label>
                <select id="f-sort" name="sort" class="w-full min-h-11 px-2 rounded-xl border border-slate-300 text-sm bg-white">
                    <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ $t('নতুন আগে', 'Newest') }}</option>
                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>{{ $t('কম দাম আগে', 'Price: low to high') }}</option>
                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>{{ $t('বেশি দাম আগে', 'Price: high to low') }}</option>
                </select>
            </div>
            <fieldset class="col-span-2 md:col-span-1 flex md:flex-col gap-3 md:gap-1 text-sm">
                <legend class="sr-only">{{ $t('সুবিধা', 'Options') }}</legend>
                <label class="inline-flex items-center gap-2 min-h-8"><input type="checkbox" name="citizenship" value="1" @checked(!empty($filters['citizenship'])) class="w-4 h-4 accent-rose-600"> {{ $t('নাগরিকত্ব যোগ্য', 'Citizenship') }}</label>
                <label class="inline-flex items-center gap-2 min-h-8"><input type="checkbox" name="installment" value="1" @checked(!empty($filters['installment'])) class="w-4 h-4 accent-rose-600"> {{ $t('কিস্তি', 'Installments') }}</label>
            </fieldset>
            <button type="submit" class="col-span-2 md:col-span-1 min-h-11 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold">{{ $t('খুঁজুন', 'Search') }}</button>
        </form>

        <div class="flex items-baseline justify-between mt-5 mb-3">
            <h2 id="listings-heading" class="text-lg sm:text-xl font-extrabold text-slate-900">
                {{ $isEnglish ? "Listings {$placeIn}" : "{$placeOf} লিস্টিং" }}
            </h2>
            <p class="text-xs text-slate-500">{{ $properties->total() }} {{ $t('টি', 'found') }}</p>
        </div>

        @if($properties->count())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($properties as $listing)
                    <x-intl-property-card :property="$listing" />
                @endforeach
            </div>
            <div class="mt-6">{{ $properties->links() }}</div>
        @else
            <div class="bg-white border border-dashed border-slate-300 rounded-2xl p-8 text-center">
                <p class="text-3xl mb-2" aria-hidden="true">🔎</p>
                <p class="font-bold text-slate-800">{{ $t('এই মুহূর্তে মিলছে এমন লিস্টিং নেই', 'No matching listings right now') }}</p>
                <p class="text-sm text-slate-600 mt-1">{{ $t('আপনার বাজেট ও পছন্দ জানান — পার্টনার ডেভেলপারদের কাছ থেকে অপশন এনে দেব।', 'Tell us your budget and needs — we will bring options from partner developers.') }}</p>
                <a href="https://wa.me/{{ $whatsappNumber }}?text={{ $whatsappText }}" target="_blank" rel="noopener"
                   class="mt-4 min-h-11 inline-flex items-center gap-2 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm">💬 {{ $t('WhatsApp-এ জানান', 'Tell us on WhatsApp') }}</a>
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $localePrefix) }}"
                   class="mt-2 sm:mt-4 sm:ml-2 min-h-11 inline-flex items-center gap-2 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm">📝 {{ $t('চাহিদা ফর্ম পূরণ করুন', 'Fill the request form') }}</a>
            </div>
        @endif
    </section>

    {{-- How buying works --}}
    <section class="max-w-6xl mx-auto px-4 mt-10" aria-labelledby="steps-heading">
        <h2 id="steps-heading" class="text-lg sm:text-xl font-extrabold text-slate-900 mb-3">
            {{ $isEnglish ? "How to buy property in {$marketName} from Bangladesh or abroad" : "বাংলাদেশ বা প্রবাস থেকে {$market['name']['bn_in']} প্রপার্টি কেনার ধাপ" }}
        </h2>
        <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach($steps as [$title, $text])
                <li class="bg-white border border-slate-200 rounded-2xl p-4">
                    <span class="inline-flex w-7 h-7 items-center justify-center rounded-full bg-rose-100 text-rose-700 text-sm font-extrabold">{{ $loop->iteration }}</span>
                    <p class="font-bold text-slate-900 mt-2">{{ $title }}</p>
                    <p class="text-sm text-slate-600 mt-1 leading-relaxed">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Tools: calculators + Chahida (no dead ends) --}}
    <section class="max-w-6xl mx-auto px-4 mt-10" aria-labelledby="tools-heading">
        <h2 id="tools-heading" class="text-lg sm:text-xl font-extrabold text-slate-900 mb-3">{{ $t('হিসাব করুন', 'Plan your numbers') }}</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @if($market['code'] === 'TR')
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/cost-calculator', $localePrefix) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 hover:border-rose-300">
                    <p class="text-2xl" aria-hidden="true">🧮</p>
                    <p class="font-bold text-slate-900 mt-1">{{ $t('মোট খরচ ও নাগরিকত্ব ক্যালকুলেটর', 'Total cost & citizenship calculator') }}</p>
                    <p class="text-sm text-slate-600 mt-1">{{ $t('দলিল ফি, ভ্যালুয়েশন, আইনজীবী — সব মিলিয়ে কত?', 'Title deed, valuation, lawyer — what is the total?') }}</p>
                </a>
            @endif
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/rental-yield-calculator', $localePrefix) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 hover:border-rose-300">
                <p class="text-2xl" aria-hidden="true">📈</p>
                <p class="font-bold text-slate-900 mt-1">{{ $t('ভাড়া আয় ক্যালকুলেটর', 'Rental yield calculator') }}</p>
                <p class="text-sm text-slate-600 mt-1">{{ $t('বছরে কত আয়, কত বছরে টাকা উঠবে?', 'Yearly income and payback years') }}</p>
            </a>
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $localePrefix) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 hover:border-rose-300">
                <p class="text-2xl" aria-hidden="true">📝</p>
                <p class="font-bold text-slate-900 mt-1">{{ $t('চাহিদা জানান', 'Tell us what you need') }}</p>
                <p class="text-sm text-slate-600 mt-1">{{ $t('মিলে গেলে আমরা লিস্টিং পাঠাব', 'We send matching listings') }}</p>
            </a>
        </div>
    </section>

    {{-- FAQ (AEO) --}}
    @if(count($faqs))
        <section class="max-w-3xl mx-auto px-4 mt-10" aria-labelledby="faq-heading">
            <h2 id="faq-heading" class="text-lg sm:text-xl font-extrabold text-slate-900 mb-3">{{ $t('সাধারণ প্রশ্ন', 'Frequently asked questions') }}</h2>
            <div class="space-y-2">
                @foreach($faqs as $faq)
                    <details class="group bg-white border border-slate-200 rounded-2xl p-4 open:shadow-sm" @if($loop->first) open @endif>
                        <summary class="cursor-pointer list-none flex items-start justify-between gap-3 font-bold text-slate-900">
                            <h3 class="text-sm sm:text-base">{{ $faq['question'] }}</h3>
                            <span class="text-slate-400 group-open:rotate-45 transition-transform text-xl leading-none" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-2 text-sm text-slate-700 leading-relaxed">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    @if($guides->count())
        <section class="max-w-6xl mx-auto px-4 mt-10" aria-labelledby="guides-heading">
            <div class="flex items-baseline justify-between mb-3">
                <h2 id="guides-heading" class="text-lg sm:text-xl font-extrabold text-slate-900">{{ $t('গাইড', 'Guides') }}</h2>
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/guides', $localePrefix) }}" class="text-sm font-semibold text-rose-700 hover:underline">{{ $t('সব গাইড', 'All guides') }} →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($guides as $guide)
                    <a href="{{ route('guides.show', $guide->slug) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 hover:border-rose-300">
                        <p class="font-bold text-slate-900">{{ $guide->title }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="max-w-3xl mx-auto px-4 mt-10">
        <x-intl-legal-disclaimer />
    </div>
</div>

@endsection

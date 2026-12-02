@extends('layouts.app')

@section('content')
@php
    $isEnglish = app()->getLocale() === 'en';
    $t = fn (string $bn, string $en): string => $isEnglish ? $en : $bn;
    $media = $property->media->sortBy('sort_order')->values();
    $images = $media->isNotEmpty()
        ? $media->map(fn ($m) => \Illuminate\Support\Str::startsWith($m->file_path, ['http://', 'https://']) ? $m->file_path : asset($m->file_path))->all()
        : [$property->cover_url];
    $approxBdt = $property->approx_bdt_price;
    $fxDate = \App\Models\Setting::get('fx_rates_updated_at');
    $whatsappText = rawurlencode(($isEnglish ? 'Hi, I am interested in: ' : 'আসসালামু আলাইকুম, এই প্রপার্টি নিয়ে জানতে চাই: ') . $property->title . ' — ' . $property->publicUrl($isEnglish ? 'en' : 'bn'));
    $completionLabels = [
        'ready' => $t('রেডি — এখনই ওঠা যাবে', 'Ready to move in'),
        'under_construction' => $t('নির্মাণাধীন', 'Under construction'),
        'off_plan' => $t('অফ-প্ল্যান (নির্মাণ শুরু হয়নি)', 'Off-plan'),
    ];
    $kindLabels = [
        'apartment' => $t('অ্যাপার্টমেন্ট', 'Apartment'), 'villa' => $t('ভিলা', 'Villa'), 'penthouse' => $t('পেন্টহাউস', 'Penthouse'),
        'commercial' => $t('কমার্শিয়াল', 'Commercial'), 'project' => $t('প্রজেক্ট', 'Project'),
    ];
    $facts = array_filter([
        [$t('ধরন', 'Type'), $kindLabels[$detail->listing_kind] ?? $detail->listing_kind, null],
        $detail->room_format ? [$t('রুম', 'Rooms'), $detail->room_format, $detail->roomFormatExplained($isEnglish)] : null,
        !$detail->room_format && $detail->bedrooms ? [$t('বেডরুম', 'Bedrooms'), (string) $detail->bedrooms, null] : null,
        $detail->bathrooms ? [$t('বাথরুম', 'Bathrooms'), (string) $detail->bathrooms, null] : null,
        $detail->size_sqft && !$detail->size_net_sqm ? [$t('সাইজ', 'Size'), number_format($detail->size_sqft) . ' sqft', '≈ ' . number_format($detail->size_sqft / 10.7639) . ' m²'] : null,
        $detail->tenure ? [$t('মালিকানা', 'Tenure'), $detail->tenure === 'freehold' ? $t('ফ্রিহোল্ড', 'Freehold') : $t('লিজহোল্ড', 'Leasehold'), $detail->lease_years ? $detail->lease_years . ' ' . $t('বছর', 'years') : null] : null,
        $detail->size_net_sqm ? [$t('নেট সাইজ', 'Net size'), rtrim(rtrim(number_format($detail->size_net_sqm, 1), '0'), '.') . ' m²', '≈ ' . number_format(\App\Models\PropertyInternationalDetail::sqmToSqft($detail->size_net_sqm)) . ' sqft'] : null,
        $detail->size_gross_sqm ? [$t('গ্রস সাইজ', 'Gross size'), rtrim(rtrim(number_format($detail->size_gross_sqm, 1), '0'), '.') . ' m²', $t('কমন এরিয়াসহ', 'incl. common areas')] : null,
        $detail->floor_number !== null && $detail->floor_number !== '' ? [$t('ফ্লোর', 'Floor'), $detail->floor_number . ($detail->total_floors ? ' / ' . $detail->total_floors : ''), null] : null,
        [$t('অবস্থা', 'Status'), $completionLabels[$detail->completion_status] ?? $detail->completion_status, $detail->completion_date ? $t('হস্তান্তর: ', 'Handover: ') . $detail->completion_date->format('M Y') : null],
        $detail->title_deed_status ? [$t('টাপু (দলিল)', 'Title deed (Tapu)'), $detail->title_deed_status === 'ready' ? $t('রেডি', 'Ready') : $t('প্রক্রিয়াধীন', 'In progress'), null] : null,
        $detail->furnishing ? [$t('ফার্নিশিং', 'Furnishing'), ['full' => $t('সম্পূর্ণ', 'Fully furnished'), 'partial' => $t('আংশিক', 'Partly furnished'), 'none' => $t('ফার্নিচার ছাড়া', 'Unfurnished')][$detail->furnishing] ?? $detail->furnishing, null] : null,
    ]);
@endphp

<div class="bg-slate-50 pb-28 md:pb-12">
    @if($isPreview)
        <div class="bg-amber-500 text-amber-950 text-center text-xs font-bold py-2 px-4">
            👁 {{ $t('প্রিভিউ — এই পেজ এখনো পাবলিক নয় (শুধু অ্যাডমিন দেখছেন, noindex)', 'Preview — not public yet (admins only, noindex)') }}
        </div>
    @endif

    <div class="max-w-6xl mx-auto px-4 pt-4">
        <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
            <ol class="flex flex-wrap items-center gap-1">
                @foreach($breadcrumbs as $crumb)
                    <li class="flex items-center gap-1 min-w-0">
                        @if(!$loop->last)
                            <a href="{{ $crumb['url'] }}" class="hover:text-rose-700">{{ $crumb['name'] }}</a><span aria-hidden="true">›</span>
                        @else
                            <span class="text-slate-700 font-semibold truncate max-w-[16rem]" aria-current="page">{{ $crumb['name'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        {{-- Gallery --}}
        <div x-data="{ active: 0, images: @js($images) }" class="grid grid-cols-1 {{ count($images) > 1 ? 'md:grid-cols-4' : '' }} gap-2">
            <div class="{{ count($images) > 1 ? 'md:col-span-3' : '' }} relative aspect-[16/10] md:aspect-[21/9] rounded-2xl overflow-hidden bg-slate-200">
                <img :src="images[active]" src="{{ $images[0] }}" alt="{{ $property->title }}" class="w-full h-full object-cover" fetchpriority="high">
                <span class="absolute bottom-3 right-3 px-2 py-1 rounded-lg bg-slate-900/75 text-white text-xs font-semibold" x-text="(active + 1) + ' / ' + images.length"></span>
            </div>
            @if(count($images) > 1)
            <div class="flex md:flex-col gap-2 overflow-x-auto md:overflow-visible">
                @foreach(array_slice($images, 0, 4) as $index => $image)
                    <button type="button" @click="active = {{ $index }}" :class="active === {{ $index }} ? 'ring-2 ring-rose-500' : ''"
                            class="shrink-0 w-24 md:w-full aspect-[4/3] rounded-xl overflow-hidden bg-slate-200" aria-label="{{ $t('ছবি', 'Photo') }} {{ $index + 1 }}">
                        <img src="{{ $image }}" alt="" loading="lazy" class="w-full h-full object-cover">
                    </button>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <div class="max-w-6xl mx-auto px-4 mt-5 grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: details --}}
        <div class="lg:col-span-2 space-y-5">
            <header>
                <div class="flex flex-wrap gap-1.5 mb-2">
                    @if($detail->citizenship_eligible)
                        <span class="px-2.5 py-1 rounded-lg bg-rose-600 text-white text-xs font-bold">🛂 {{ $t('নাগরিকত্ব যোগ্য*', 'Citizenship eligible*') }}</span>
                    @endif
                    @if($detail->residence_permit_eligible)
                        <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-800 border border-rose-200 text-xs font-bold">🏠 {{ $t('রেসিডেন্স পারমিট যোগ্য*', 'Residence permit eligible*') }}</span>
                    @endif
                    @if($detail->has_installment)
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-800 text-xs font-bold">💳 {{ $t('কিস্তি সুবিধা', 'Installments') }}</span>
                    @endif
                    @if($detail->partner_type === 'developer')
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-800 text-xs font-bold">🤝 {{ $t('পার্টনার ডেভেলপার', 'Partner developer') }}</span>
                    @elseif($detail->partner_type === 'agent')
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-800 text-xs font-bold">🤝 {{ $t('পার্টনার এজেন্ট', 'Partner agent') }}</span>
                    @endif
                    @if($detail->documents_seen)
                        <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-800 text-xs font-bold">📄 {{ $t('কাগজ দেখা হয়েছে', 'Documents seen') }}</span>
                    @endif
                </div>
                <h1 class="text-xl sm:text-3xl font-extrabold text-slate-900 leading-tight">{{ $property->title }}</h1>
                <p class="mt-1 text-sm text-slate-600">📍 {{ trim(($detail->district ? $detail->district . ', ' : '') . $cityName . ', ' . $marketName) }}
                    @if($detail->city_side) · {{ $detail->city_side === 'european' ? $t('ইউরোপিয়ান সাইড', 'European side') : $t('এশিয়ান সাইড', 'Asian side') }} @endif
                </p>
            </header>

            {{-- Price (mobile) --}}
            <div class="lg:hidden bg-white border border-slate-200 rounded-2xl p-4">
                @include('pages.international.partials.price-block')
            </div>

            <section aria-labelledby="facts-heading" class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5">
                <h2 id="facts-heading" class="text-base font-extrabold text-slate-900 mb-3">{{ $t('মূল তথ্য', 'Key facts') }}</h2>
                <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($facts as [$label, $value, $hint])
                        <div class="rounded-xl bg-slate-50 p-3">
                            <dt class="text-[11px] font-semibold text-slate-500">{{ $label }}</dt>
                            <dd class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $value }}</dd>
                            @if($hint)<dd class="text-[11px] text-slate-500 mt-0.5">{{ $hint }}</dd>@endif
                        </div>
                    @endforeach
                </dl>
                @if($detail->has_installment && $detail->installment_note)
                    <p class="mt-3 text-sm text-slate-700 bg-rose-50/60 rounded-xl p-3"><span class="font-bold">💳 {{ $t('কিস্তি:', 'Installments:') }}</span> {{ $detail->installment_note }}</p>
                @endif
            </section>

            @if($property->description)
                <section aria-labelledby="desc-heading" class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5">
                    <h2 id="desc-heading" class="text-base font-extrabold text-slate-900 mb-2">{{ $t('বিস্তারিত', 'About this property') }}</h2>
                    <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $property->description }}</div>
                </section>
            @endif

            @if(!empty($detail->amenities) || !empty($detail->nearby))
                <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @if(!empty($detail->amenities))
                        <div class="bg-white border border-slate-200 rounded-2xl p-4">
                            <h2 class="text-base font-extrabold text-slate-900 mb-2">{{ $t('সুবিধাসমূহ', 'Amenities') }}</h2>
                            <ul class="flex flex-wrap gap-1.5">
                                @foreach($detail->amenities as $amenity)
                                    <li class="px-2.5 py-1 rounded-lg bg-slate-100 text-xs font-semibold text-slate-700">✓ {{ $amenity }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    @if(!empty($detail->nearby))
                        <div class="bg-white border border-slate-200 rounded-2xl p-4">
                            <h2 class="text-base font-extrabold text-slate-900 mb-2">{{ $t('কাছাকাছি', 'Nearby') }}</h2>
                            <ul class="space-y-1.5 text-sm">
                                @foreach($detail->nearby as $place)
                                    <li class="flex justify-between gap-3"><span class="text-slate-700">{{ $place['label'] ?? '' }}</span><span class="font-bold text-slate-900 shrink-0">{{ $place['minutes'] ?? '' }} {{ $t('মিনিট', 'min') }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </section>
            @endif

            <section aria-labelledby="faq-heading">
                <h2 id="faq-heading" class="text-base sm:text-lg font-extrabold text-slate-900 mb-2">{{ $t('এই প্রপার্টি নিয়ে প্রশ্ন', 'Questions about this property') }}</h2>
                <div class="space-y-2">
                    @foreach($faqs as $faq)
                        <details class="group bg-white border border-slate-200 rounded-2xl p-4" @if($loop->first) open @endif>
                            <summary class="cursor-pointer list-none flex items-start justify-between gap-3 font-bold text-slate-900">
                                <h3 class="text-sm sm:text-base">{{ $faq['question'] }}</h3>
                                <span class="text-slate-400 group-open:rotate-45 transition-transform text-xl leading-none" aria-hidden="true">+</span>
                            </summary>
                            <p class="mt-2 text-sm text-slate-700 leading-relaxed">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
                @if($detail->citizenship_eligible || $detail->residence_permit_eligible)
                    <p class="mt-2 text-[11px] text-slate-500">* {{ $t('চূড়ান্ত অনুমোদন সংশ্লিষ্ট দেশের সরকারের; শর্ত প্রযোজ্য।', 'Final approval is decided by the government; conditions apply.') }}</p>
                @endif
            </section>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/cost-calculator', $isEnglish ? 'en' : 'bn') }}?price={{ (int) $property->raw_price }}" class="flex items-center gap-3 bg-white border border-slate-200 rounded-2xl p-4 hover:border-rose-300">
                        <span class="text-2xl" aria-hidden="true">🧮</span>
                        <span><span class="block font-bold text-slate-900">{{ $t('এই দামে মোট খরচ কত?', 'Total cost at this price?') }}</span><span class="text-xs text-slate-600">{{ $t('সরকারি ফি ও আইনজীবী সহ', 'Incl. government fees and lawyer') }}</span></span>
                    </a>
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/rental-yield-calculator', $isEnglish ? 'en' : 'bn') }}?price={{ (int) $property->raw_price }}" class="flex items-center gap-3 bg-white border border-slate-200 rounded-2xl p-4 hover:border-rose-300">
                    <span class="text-2xl" aria-hidden="true">📈</span>
                    <span><span class="block font-bold text-slate-900">{{ $t('ভাড়া দিলে কত আয়?', 'Rental income?') }}</span><span class="text-xs text-slate-600">{{ $t('রিটার্ন ও টাকা ওঠার সময়', 'Yield and payback') }}</span></span>
                </a>
            </div>

            <x-intl-legal-disclaimer />
        </div>

        {{-- Right: sticky price + inquiry --}}
        <aside class="space-y-4" id="inquiry">
            <div class="lg:sticky lg:top-24 space-y-4">
                <div class="hidden lg:block bg-white border border-slate-200 rounded-2xl p-5">
                    @include('pages.international.partials.price-block')
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <h2 class="text-base font-extrabold text-slate-900 mb-1">{{ $t('ফ্রি ভিডিও ট্যুর বা প্রশ্ন', 'Free video tour or question') }}</h2>
                    <p class="text-xs text-slate-600 mb-3">{{ $isEnglish ? 'Pick a time in your own time zone — we match it to Dhaka and ' . $market['name']['en'] . ' time.' : 'আপনার দেশের সময় অনুযায়ী সময় বেছে নিন — আমরা ঢাকা ও ' . $market['name']['bn_of'] . ' সময় মিলিয়ে নেব।' }}</p>
                    @include('pages.international.partials.inquiry-form')
                </div>
            </div>
        </aside>
    </div>

    @if($similar->count())
        <section class="max-w-6xl mx-auto px-4 mt-10" aria-labelledby="similar-heading">
            <h2 id="similar-heading" class="text-lg font-extrabold text-slate-900 mb-3">{{ $isEnglish ? "More in {$cityName}" : "{$cityNameOf} আরও প্রপার্টি" }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($similar as $similarProperty)
                    <x-intl-property-card :property="$similarProperty" />
                @endforeach
            </div>
        </section>
    @endif
</div>

{{-- Mobile: one floating "video tour" pill, left side, above the site's bottom nav (WhatsApp float stays on the right) --}}
<a href="#inquiry" class="lg:hidden fixed left-3 bottom-[76px] z-40 min-h-12 inline-flex items-center gap-2 px-5 rounded-full bg-rose-600 text-white font-bold text-sm shadow-lg shadow-rose-600/30">
    🎥 {{ $t('ফ্রি ভিডিও ট্যুর', 'Free video tour') }}
</a>
@endsection

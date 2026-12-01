@extends('layouts.app')

@section('content')
@php
    $isEnglish = app()->getLocale() === 'en';
    $t = fn (string $bn, string $en): string => $isEnglish ? $en : $bn;
    $tax = $facts['annual_property_tax_percent'] ?? null;
    $currency = $market['currency'];
    $symbol = config("markets.currencies.{$currency}.symbol", $currency);
@endphp

<div class="bg-slate-50 pb-24">
    @if($isPreview)
        <div class="bg-amber-500 text-amber-950 text-center text-xs font-bold py-2 px-4">👁 {{ $t('প্রিভিউ — শুধু অ্যাডমিন দেখছেন', 'Preview — admins only') }}</div>
    @endif

    <div class="max-w-4xl mx-auto px-4 pt-6"
         x-data="{
            price: {{ (int) request('price', 200000) }},
            rent: {{ (int) request('rent', 900) }},
            fees: 60,
            taxPct: @js($tax ? (float) $tax['value'] : null),
            mgmtPct: 10,
            emptyMonths: 1,
            rate: @js($rates[$currency] ?? null),
            sym: @js($symbol),
            isEn: @js($isEnglish),
            get gross() { return this.rent * 12; },
            get costs() { return this.fees * 12 + this.price * (Number(this.taxPct) || 0) / 100 + this.rent * (12 - this.emptyMonths) * this.mgmtPct / 100 + this.rent * this.emptyMonths; },
            get net() { return Math.max(0, this.gross - this.costs); },
            get grossYield() { return this.price ? this.gross / this.price * 100 : 0; },
            get netYield() { return this.price ? this.net / this.price * 100 : 0; },
            get payback() { return this.net > 0 ? this.price / this.net : null; },
            money(v) { return this.sym + Math.round(v).toLocaleString('en-US'); },
            bdt(v) { if (!this.rate) return ''; const b = v * this.rate; return '≈ ৳' + (b >= 1e7 ? (b / 1e7).toFixed(2) + (this.isEn ? ' Crore' : ' কোটি') : (b / 1e5).toFixed(2) + (this.isEn ? ' Lac' : ' লাখ')); },
         }">

        <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'], $isEnglish ? 'en' : 'bn') }}" class="hover:text-rose-700">{{ $market['name'][$isEnglish ? 'en' : 'bn'] }}</a> ›
            <span class="text-slate-700 font-semibold">{{ $t('ভাড়া আয় ক্যালকুলেটর', 'Rental yield calculator') }}</span>
        </nav>

        <div class="flex items-start gap-3">
            <x-market-flag :code="$market['code']" class="w-9 h-6 mt-1" />
            <div class="flex-1">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
                    {{ $isEnglish ? 'Rental yield calculator — ' . $market['name']['en'] : $market['name']['bn_of'] . ' ফ্ল্যাটে ভাড়া আয় (Rental Yield) ক্যালকুলেটর' }}
                </h1>
                <p class="mt-2 text-slate-600">{{ $t('ফ্ল্যাট কিনে ভাড়া দিলে বছরে কত আয়, শতকরা কত রিটার্ন এবং কত বছরে টাকা উঠবে — ডলার ও আনুমানিক টাকায়।', 'Yearly income, yield and payback years if you rent out the flat — in USD and approximate BDT.') }}</p>
            </div>
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/rental-yield-calculator', $isEnglish ? 'bn' : 'en') }}" class="text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-white text-slate-700 shrink-0">{{ $isEnglish ? 'বাংলায়' : 'English' }}</a>
        </div>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-5 gap-5">
            <section class="lg:col-span-3 bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-4" aria-label="{{ $t('ইনপুট', 'Inputs') }}">
                @foreach([
                    ['price', $t('দাম', 'Price') . " ({$currency})", '1000'],
                    ['rent', $t('মাসিক ভাড়া', 'Monthly rent') . " ({$currency})", '10'],
                    ['fees', ($market['code'] === 'TR' ? $t('মাসিক বিল্ডিং চার্জ (Aidat)', 'Monthly building fee (Aidat)') : $t('মাসিক মেইনটেন্যান্স ফি', 'Monthly maintenance fee')) . " ({$currency})", '5'],
                    ['mgmtPct', $t('ম্যানেজমেন্ট ফি (% ভাড়ার)', 'Management fee (% of rent)'), '1'],
                    ['emptyMonths', $t('বছরে খালি থাকবে (মাস)', 'Empty months per year'), '1'],
                ] as [$model, $label, $step])
                    <div>
                        <label for="y-{{ $model }}" class="block text-xs font-semibold text-slate-700 mb-1">{{ $label }}</label>
                        <input id="y-{{ $model }}" type="number" min="0" step="{{ $step }}" x-model.number="{{ $model }}" inputmode="decimal"
                               class="w-full min-h-11 px-3 rounded-xl border border-slate-300 text-sm font-semibold focus:ring-2 focus:ring-rose-500 focus:outline-none">
                    </div>
                @endforeach
                <div>
                    <label for="y-tax" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('বার্ষিক প্রপার্টি ট্যাক্স (%)', 'Yearly property tax (%)') }}</label>
                    <input id="y-tax" type="number" min="0" step="0.01" x-model.number="taxPct" placeholder="{{ $t('লিখুন', 'enter') }}"
                           class="w-full min-h-11 px-3 rounded-xl border border-slate-300 text-sm font-semibold focus:ring-2 focus:ring-rose-500 focus:outline-none">
                    <p class="text-[11px] mt-1 {{ $tax ? 'text-slate-500' : 'text-amber-700' }}">
                        @if($tax && $tax['source_url'])
                            {{ $t('সোর্স:', 'Source:') }} <a href="{{ $tax['source_url'] }}" target="_blank" rel="noopener" class="underline">{{ $tax['source_name'] ?: $t('লিংক', 'link') }}</a> · {{ $tax['verified_at'] }}
                        @else
                            {{ $t('যাচাই করা হার এখনো নেই — নিজে লিখুন।', 'No verified rate yet — enter your own.') }}
                        @endif
                    </p>
                </div>
                <p class="sm:col-span-2 text-[11px] text-slate-500">{{ $t('ডিফল্ট সংখ্যাগুলো শুধু উদাহরণ — নিজের প্রপার্টির তথ্য দিয়ে বদলে নিন।', 'Default numbers are only an example — replace them with your property’s figures.') }}</p>
            </section>

            <aside class="lg:col-span-2" aria-live="polite">
                <div id="yield-panel" class="bg-slate-900 text-white rounded-2xl p-5 lg:sticky lg:top-24 space-y-3 scroll-mt-20">
                    <div class="grid grid-cols-2 gap-3">
                        <div><p class="text-xs text-slate-300">{{ $t('গ্রস রিটার্ন', 'Gross yield') }}</p><p class="text-2xl font-extrabold" x-text="grossYield.toFixed(2) + '%'"></p></div>
                        <div><p class="text-xs text-slate-300">{{ $t('নেট রিটার্ন', 'Net yield') }}</p><p class="text-2xl font-extrabold text-emerald-300" x-text="netYield.toFixed(2) + '%'"></p></div>
                    </div>
                    <dl class="space-y-1.5 text-sm border-t border-white/10 pt-3">
                        <div class="flex justify-between gap-2"><dt class="text-slate-300">{{ $t('বছরের ভাড়া', 'Yearly rent') }}</dt><dd class="font-semibold text-right"><span x-text="money(gross)"></span> <span class="block text-[11px] text-slate-400" x-text="bdt(gross)"></span></dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-300">{{ $t('বছরের খরচ', 'Yearly costs') }}</dt><dd class="font-semibold" x-text="money(costs)"></dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-300">{{ $t('নেট আয়', 'Net income') }}</dt><dd class="font-semibold text-right"><span x-text="money(net)"></span> <span class="block text-[11px] text-slate-400" x-text="bdt(net)"></span></dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-300">{{ $t('মাসে নেট', 'Net per month') }}</dt><dd class="font-semibold text-right"><span x-text="money(net / 12)"></span> <span class="block text-[11px] text-slate-400" x-text="bdt(net / 12)"></span></dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-300">{{ $t('টাকা উঠবে', 'Payback') }}</dt><dd class="font-semibold" x-text="payback ? payback.toFixed(1) + (isEn ? ' years' : ' বছরে') : '—'"></dd></div>
                    </dl>
                    <p class="text-[11px] text-slate-400">{{ $t('মুদ্রার দাম বদলালে টাকায় আয়ও বদলাবে। ট্যাক্স ও আইন আপনার অবস্থার উপর নির্ভর করে।', 'Currency changes affect your income in BDT. Tax depends on your situation.') }}</p>
                    <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $isEnglish ? 'en' : 'bn') }}"
                       class="w-full min-h-12 inline-flex items-center justify-center rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm">{{ $t('ভাড়া আয়ের জন্য প্রপার্টি খুঁজুন', 'Find rental-income property') }} →</a>
                </div>
            </aside>
        </div>

        <a href="#yield-panel" class="lg:hidden fixed left-3 bottom-[76px] z-40 min-h-12 inline-flex items-center gap-2 px-4 rounded-full bg-slate-900 text-white text-sm font-bold shadow-lg">
            {{ $t('নেট রিটার্ন', 'Net yield') }}: <span x-text="netYield.toFixed(2) + '%'"></span>
        </a>

        <section class="mt-8 space-y-2" aria-labelledby="faq-heading">
            <h2 id="faq-heading" class="text-lg font-extrabold text-slate-900">{{ $t('সাধারণ প্রশ্ন', 'FAQ') }}</h2>
            @foreach($faqs as $faq)
                <details class="bg-white border border-slate-200 rounded-2xl p-4" open>
                    <summary class="cursor-pointer font-bold text-slate-900"><h3 class="inline text-sm sm:text-base">{{ $faq['question'] }}</h3></summary>
                    <p class="mt-2 text-sm text-slate-700 leading-relaxed">{{ $faq['answer'] }}</p>
                </details>
            @endforeach
        </section>

        <div class="mt-6"><x-intl-legal-disclaimer /></div>
    </div>
</div>
@endsection

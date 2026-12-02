@extends('layouts.app')

@section('content')
@php
    $isEnglish = app()->getLocale() === 'en';
    $t = fn (string $bn, string $en): string => $isEnglish ? $en : $bn;
    $currency = $market['currency'];
    $symbol = config("markets.currencies.{$currency}.symbol", $currency);
    $secondary = collect($market['display_currencies'] ?? [])->first(fn ($c) => $c !== $currency);
    $isTurkey = $market['code'] === 'TR';
    $lines = collect($costFacts)->map(fn ($meta, $key) => [
        'key' => $key,
        'label' => $meta[$isEnglish ? 'en' : 'bn'],
        'kind' => $meta['kind'],
        'value' => isset($facts[$key]) ? (float) $facts[$key]['value'] : null,
        'source_name' => $facts[$key]['source_name'] ?? null,
        'source_url' => $facts[$key]['source_url'] ?? null,
        'verified_at' => $facts[$key]['verified_at'] ?? null,
        'stale' => $facts[$key]['stale'] ?? false,
    ])->values();
    $prefillPrice = (int) request('price', 250000);
@endphp

<div class="bg-slate-50 pb-24">
    @if($isPreview)
        <div class="bg-amber-500 text-amber-950 text-center text-xs font-bold py-2 px-4">👁 {{ $t('প্রিভিউ — শুধু অ্যাডমিন দেখছেন', 'Preview — admins only') }}</div>
    @endif

    <div class="max-w-4xl mx-auto px-4 pt-6"
         x-data="{
            price: {{ $prefillPrice }},
            lines: @js($lines),
            rateBdt: @js($rates[$currency] ?? null),
            rateSecondary: (@js($rates[$currency] ?? null) && @js($secondary ? ($rates[$secondary] ?? null) : null)) ? @js($rates[$currency] ?? null) / @js($secondary ? ($rates[$secondary] ?? null) : null) : null,
            secondarySymbol: @js($secondary ? config('markets.currencies.' . $secondary . '.symbol', $secondary) : ''),
            sym: @js($symbol),
            thresholds: @js($thresholds),
            state: @js(array_key_first($thresholds) ?? ''),
            get threshold() { return this.thresholds[this.state] || null; },
            get citizenshipMin() { return this.threshold ? Number(this.threshold.value) : null; },
            isEn: @js($isEnglish),
            amount(line) { if (line.value === null || line.value === '' || isNaN(line.value)) return 0; return line.kind === 'percent' ? this.price * Number(line.value) / 100 : Number(line.value); },
            get extras() { return this.lines.reduce((sum, l) => sum + this.amount(l), 0); },
            get total() { return Number(this.price || 0) + this.extras; },
            usd(v) { return this.sym + (this.sym.length > 1 ? ' ' : '') + Math.round(v).toLocaleString('en-US'); },
            bdt(v) { if (!this.rateBdt) return ''; const b = v * this.rateBdt; return '≈ ৳' + (b >= 1e7 ? (b / 1e7).toFixed(2) + (this.isEn ? ' Crore' : ' কোটি') : (b / 1e5).toFixed(2) + (this.isEn ? ' Lac' : ' লাখ')); },
            tl(v) { return this.rateSecondary ? '≈ ' + this.secondarySymbol + Math.round(v * this.rateSecondary).toLocaleString('en-US') : ''; },
            get missing() { return this.lines.filter(l => l.value === null).length; },
         }">

        <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'], $isEnglish ? 'en' : 'bn') }}" class="hover:text-rose-700">{{ $market['name'][$isEnglish ? 'en' : 'bn'] }}</a> ›
            <span class="text-slate-700 font-semibold">{{ $t('খরচ ক্যালকুলেটর', 'Cost calculator') }}</span>
        </nav>

        <div class="flex items-start gap-3">
            <x-market-flag :code="$market['code']" class="w-9 h-6 mt-1" />
            <div class="flex-1">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">{{ $isEnglish ? $market['name']['en'] . ' property buying cost calculator' : $market['name']['bn_in'] . ' প্রপার্টি কেনার মোট খরচ ক্যালকুলেটর' }}</h1>
                <p class="mt-2 text-slate-600">{{ $isEnglish ? 'Add government fees, lawyer and other costs to the price and see the total in ' . $currency . ' and approximate BDT. Every rate shows its source and verified date.' : 'দামের সাথে সরকারি ফি, আইনজীবী ও অন্যান্য খরচ যোগ করে ' . $currency . ' ও আনুমানিক টাকায় মোট খরচ দেখুন। প্রতিটি হারের পাশে সোর্স ও যাচাইয়ের তারিখ আছে।' }}</p>
            </div>
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/cost-calculator', $isEnglish ? 'bn' : 'en') }}" class="text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-white text-slate-700 shrink-0">{{ $isEnglish ? 'বাংলায়' : 'English' }}</a>
        </div>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-5 gap-5">
            <section class="lg:col-span-3 bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 space-y-4" aria-labelledby="inputs-heading">
                <h2 id="inputs-heading" class="text-base font-extrabold text-slate-900">{{ $t('আপনার হিসাব', 'Your numbers') }}</h2>
                <div>
                    <label for="price" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('প্রপার্টির দাম', 'Property price') }} ({{ $currency }})</label>
                    <input id="price" type="number" min="0" step="1000" x-model.number="price" inputmode="numeric"
                           class="w-full min-h-12 px-3 rounded-xl border border-slate-300 text-lg font-bold focus:ring-2 focus:ring-rose-500 focus:outline-none">
                    <input type="range" min="50000" max="1500000" step="5000" x-model.number="price" class="w-full mt-2 accent-rose-600" aria-label="{{ $t('দাম স্লাইডার', 'Price slider') }}">
                </div>

                <div class="space-y-3">
                    <template x-for="line in lines" :key="line.key">
                        <div class="rounded-xl border border-slate-200 p-3" :class="line.stale ? 'border-amber-300 bg-amber-50/40' : ''">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <label :for="'f-' + line.key" class="w-full sm:w-auto sm:flex-1 text-sm font-semibold text-slate-800" x-text="line.label"></label>
                                <div class="flex items-center gap-1">
                                    <span x-show="line.kind === 'money'" class="text-sm text-slate-500">{{ $symbol }}</span>
                                    <input :id="'f-' + line.key" type="number" min="0" step="0.01" x-model.number="line.value"
                                           :placeholder="isEn ? 'enter' : 'লিখুন'"
                                           class="w-24 min-h-10 px-2 rounded-lg border border-slate-300 text-sm text-right focus:ring-2 focus:ring-rose-500 focus:outline-none">
                                    <span x-show="line.kind === 'percent'" class="text-sm text-slate-500">%</span>
                                </div>
                                <span class="ml-auto w-24 text-right text-sm font-bold text-slate-900" x-text="usd(amount(line))"></span>
                            </div>
                            <p class="text-[11px] mt-1" :class="line.source_url ? 'text-slate-500' : 'text-amber-700'">
                                <template x-if="line.source_url">
                                    <span>{{ $t('সোর্স:', 'Source:') }} <a :href="line.source_url" target="_blank" rel="noopener" class="underline" x-text="line.source_name || '{{ $t('লিংক', 'link') }}'"></a> · {{ $t('যাচাই:', 'verified:') }} <span x-text="line.verified_at || '—'"></span><span x-show="line.stale"> ⚠️ {{ $t('পুরোনো হতে পারে', 'may be outdated') }}</span></span>
                                </template>
                                <template x-if="!line.source_url">
                                    <span>{{ $t('যাচাই করা হার এখনো যোগ হয়নি — আপনার এজেন্ট/আইনজীবীর দেওয়া হার লিখুন।', 'No verified rate yet — enter the rate your agent/lawyer gave you.') }}</span>
                                </template>
                            </p>
                        </div>
                    </template>
                </div>
            </section>

            <aside class="lg:col-span-2 space-y-4" aria-live="polite">
                <div id="total-panel" class="bg-slate-900 text-white rounded-2xl p-5 lg:sticky lg:top-24 scroll-mt-20">
                    <p class="text-xs font-semibold text-slate-300 uppercase tracking-wide">{{ $t('মোট খরচ', 'Total cost') }}</p>
                    <p class="text-3xl font-extrabold mt-1" x-text="usd(total)"></p>
                    <p class="text-sm text-slate-300" x-text="[bdt(total), tl(total)].filter(Boolean).join(' · ')"></p>
                    <dl class="mt-4 space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-300">{{ $t('দাম', 'Price') }}</dt><dd class="font-semibold" x-text="usd(price || 0)"></dd></div>
                        <div class="flex justify-between"><dt class="text-slate-300">{{ $t('অতিরিক্ত খরচ', 'Extra costs') }}</dt><dd class="font-semibold" x-text="usd(extras) + ' (' + (price ? (extras / price * 100).toFixed(1) : 0) + '%)'"></dd></div>
                    </dl>
                    <p x-show="missing > 0" class="mt-3 text-[11px] text-amber-300" x-text="(isEn ? missing + ' cost line(s) have no rate yet — total may be higher.' : missing + 'টি খরচের হার এখনো নেই — মোট খরচ বেশি হতে পারে।')"></p>

                    @if(count($thresholds))
                        @if(!$isTurkey)
                            <label for="state" class="block mt-4 text-xs font-semibold text-slate-300">{{ $t('স্টেট', 'State') }}</label>
                            <select id="state" x-model="state" class="mt-1 w-full min-h-10 px-2 rounded-lg bg-white/10 border border-white/20 text-sm text-white">
                                @foreach($thresholds as $slug => $threshold)
                                    <option value="{{ $slug }}" class="text-slate-900">{{ $market['cities'][$slug][$isEnglish ? 'en' : 'bn'] ?? $slug }}</option>
                                @endforeach
                            </select>
                        @endif
                        <div class="mt-3 rounded-xl p-3" x-show="threshold" :class="price >= citizenshipMin ? 'bg-emerald-500/20 border border-emerald-400/40' : 'bg-white/10 border border-white/10'">
                            <p class="text-sm font-bold">{{ $isTurkey ? '🛂' : '🏷' }} <span x-text="threshold && threshold.label"></span></p>
                            <p class="text-sm mt-1" x-show="price >= citizenshipMin">{{ $t('দাম বর্তমান সীমা পূরণ করে', 'Price meets the current minimum') }} (<span x-text="usd(citizenshipMin || 0)"></span>)</p>
                            <p class="text-sm mt-1" x-show="price < citizenshipMin">{{ $t('সীমা থেকে কম:', 'Below the minimum by') }} <span class="font-bold" x-text="usd((citizenshipMin || 0) - price)"></span></p>
                            <p class="text-[11px] text-slate-300 mt-1">{{ $t('অন্যান্য শর্ত ও সরকারি অনুমোদন প্রযোজ্য।', 'Other conditions and government approval apply.') }}
                                <template x-if="threshold && threshold.source_url"><span><a :href="threshold.source_url" target="_blank" rel="noopener" class="underline">{{ $t('সোর্স', 'Source') }}</a> · <span x-text="threshold.verified_at"></span></span></template>
                            </p>
                        </div>
                    @endif

                    <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $isEnglish ? 'en' : 'bn') }}"
                       class="mt-4 w-full min-h-12 inline-flex items-center justify-center rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm">
                        {{ $t('এই বাজেটে প্রপার্টি খুঁজে দিন', 'Find property in this budget') }} →
                    </a>
                </div>
            </aside>
        </div>

        {{-- Mobile: total always visible (left pill; WhatsApp float stays right) --}}
        <a href="#total-panel" class="lg:hidden fixed left-3 bottom-[76px] z-40 min-h-12 inline-flex items-center gap-2 px-4 rounded-full bg-slate-900 text-white text-sm font-bold shadow-lg">
            {{ $t('মোট', 'Total') }}: <span x-text="usd(total)"></span>
        </a>

        <section class="mt-8 space-y-2" aria-labelledby="faq-heading">
            <h2 id="faq-heading" class="text-lg font-extrabold text-slate-900">{{ $t('সাধারণ প্রশ্ন', 'FAQ') }}</h2>
            @foreach($faqs as $faq)
                <details class="bg-white border border-slate-200 rounded-2xl p-4" @if($loop->first) open @endif>
                    <summary class="cursor-pointer font-bold text-slate-900"><h3 class="inline text-sm sm:text-base">{{ $faq['question'] }}</h3></summary>
                    <p class="mt-2 text-sm text-slate-700 leading-relaxed">{{ $faq['answer'] }}</p>
                </details>
            @endforeach
        </section>

        <div class="mt-6"><x-intl-legal-disclaimer /></div>
    </div>
</div>
@endsection

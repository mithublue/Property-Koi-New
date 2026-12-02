@extends('layouts.app')

@section('content')
@php
    $isEnglish = app()->getLocale() === 'en';
    $t = fn (string $bn, string $en): string => $isEnglish ? $en : $bn;
    $mName = $market['name'][$isEnglish ? 'en' : 'bn'];
    $symbol = config('markets.currencies.' . $market['currency'] . '.symbol', $market['currency']);
    $purposes = [
        'citizenship' => ['🛂', $t('নাগরিকত্ব / পাসপোর্ট', 'Citizenship / passport'), $t('দ্বিতীয় পাসপোর্টের জন্য কিনতে চাই', 'I want a second passport')],
        'residence' => ['🏠', $t('রেসিডেন্স / লম্বা সময় থাকা', 'Residence / long stay'), $t('ওখানে থাকার অনুমতি চাই', 'I want to live there')],
        'rental_income' => ['💵', $t('ভাড়া থেকে আয়', 'Rental income'), $t('কিনে ভাড়া দেব', 'Buy and rent it out')],
        'study' => ['🎓', $t('সন্তানের পড়াশোনা', "Children's study"), $t('সন্তান ওখানে পড়বে', 'My child will study there')],
        'own_use' => ['🌴', $t('নিজে থাকা / ছুটি কাটানো', 'Own use / holiday home'), $t('নিজের বা পরিবারের জন্য', 'For me or my family')],
    ];
    if ($market['code'] !== 'TR') {
        $purposes['citizenship'][2] = $t('এখানে প্রপার্টি কিনে নাগরিকত্ব মেলে না, তবু জানতে চাই', 'Property does not give citizenship here, but I want to know more');
    }
    $completion = ['ready' => $t('রেডি — এখনই উঠতে পারব', 'Ready — move in now'), 'under_construction' => $t('নির্মাণাধীন', 'Under construction'), 'off_plan' => $t('অফ-প্ল্যান (এখনো শুরু হয়নি)', 'Off-plan (not started)')];
    $timelines = ['asap' => ['⚡', $t('যত দ্রুত সম্ভব', 'As soon as possible')], 'within_3_months' => ['📅', $t('৩ মাসের মধ্যে', 'Within 3 months')], 'within_6_months' => ['🗓', $t('৬ মাসের মধ্যে', 'Within 6 months')], 'within_1_year' => ['⏳', $t('১ বছরের মধ্যে', 'Within 1 year')], 'just_exploring' => ['👀', $t('শুধু ঘুরে দেখছি', 'Just looking around')]];
    $dialCodes = [['BD', 'Bangladesh', '+880'], ['SA', 'Saudi Arabia', '+966'], ['AE', 'UAE', '+971'], ['QA', 'Qatar', '+974'], ['KW', 'Kuwait', '+965'], ['OM', 'Oman', '+968'], ['BH', 'Bahrain', '+973'], ['MY', 'Malaysia', '+60'], ['SG', 'Singapore', '+65'], ['TR', 'Turkey', '+90'], ['GB', 'United Kingdom', '+44'], ['IT', 'Italy', '+39'], ['US', 'USA', '+1'], ['CA', 'Canada', '+1'], ['AU', 'Australia', '+61']];
    $chip = 'cursor-pointer select-none inline-flex items-center gap-1.5 min-h-11 px-4 rounded-full border-2 text-sm font-bold transition has-checked:bg-rose-600 has-checked:text-white has-checked:border-rose-600 bg-white text-slate-700 border-slate-200 hover:border-rose-400 has-focus-visible:ring-2 has-focus-visible:ring-rose-400';
    $card = 'cursor-pointer select-none flex items-start gap-3 p-4 sm:p-5 rounded-2xl border-2 bg-white text-left transition has-checked:border-rose-600 has-checked:ring-4 has-checked:ring-rose-500/15 border-slate-200 hover:border-rose-400 has-focus-visible:ring-2 has-focus-visible:ring-rose-400';
    $kicker = 'text-xs font-black uppercase tracking-wider text-rose-700';
    $q = 'text-2xl sm:text-3xl font-black text-slate-900 leading-tight';
    $hint = 'text-sm sm:text-base font-semibold text-slate-600';
    $startStep = $errors->any() ? 6 : 0;
@endphp

<div class="bg-[#fdfbf7] min-h-[calc(100vh-80px)] pb-28">
    @if($isPreview)
        <div class="bg-amber-500 text-amber-950 text-center text-xs font-bold py-2 px-4">👁 {{ $t('প্রিভিউ — শুধু অ্যাডমিন দেখছেন', 'Preview — admins only') }}</div>
    @endif

    <form method="POST" action="{{ route('intl.chahida.store', $market['slug']) }}" novalidate
          class="max-w-3xl mx-auto px-4 pt-6"
          x-data="{
            step: {{ $startStep }}, totalSteps: 6, isEn: {{ $isEnglish ? 'true' : 'false' }},
            purpose: '{{ old('purpose') }}', needPurpose: false,
            dial: 'BD|+880|Bangladesh', local: '{{ old('local_phone') }}', name: @js(old('buyer_name', '')), contactError: false,
            get phone() { const d = this.local.replace(/[^0-9]/g, '').replace(/^0+/, ''); return d ? this.dial.split('|')[1] + d : ''; },
            get country() { return this.dial.split('|')[2]; },
            get progress() { return Math.round((this.step / this.totalSteps) * 100); },
            tz: (() => { try { return Intl.DateTimeFormat().resolvedOptions().timeZone } catch (e) { return '' } })(),
            toBn(n) { return String(n).replace(/[0-9]/g, d => '০১২৩৪৫৬৭৮৯'[d]); },
            init() {
                const map = { 'Asia/Riyadh': 'SA', 'Asia/Dubai': 'AE', 'Asia/Qatar': 'QA', 'Asia/Kuwait': 'KW', 'Asia/Muscat': 'OM', 'Asia/Bahrain': 'BH', 'Asia/Kuala_Lumpur': 'MY', 'Asia/Singapore': 'SG', 'Europe/Istanbul': 'TR', 'Europe/London': 'GB', 'Europe/Rome': 'IT' };
                const iso = map[this.tz]; if (iso) { const o = Array.from(this.$el.querySelectorAll('option')).find(x => x.value.startsWith(iso + '|')); if (o) this.dial = o.value; }
            },
            go(n) { this.step = n; window.scrollTo({ top: 0, behavior: 'smooth' }); },
            next() {
                if (this.step === 1 && !this.purpose) { this.needPurpose = true; return; }
                if (this.step < this.totalSteps) this.go(this.step + 1);
            },
            back() { if (this.step > 0) this.go(this.step - 1); },
            pick(n) { setTimeout(() => this.go(n), 180); },
            submit(e) {
                if (!this.purpose) { e.preventDefault(); this.needPurpose = true; this.go(1); return; }
                if (!this.name.trim() || !this.phone) { e.preventDefault(); this.contactError = true; }
            }
          }"
          @submit="submit($event)">
        @csrf
        <input type="hidden" name="buyer_phone" :value="phone">
        <input type="hidden" name="buyer_country" :value="country">
        <input type="hidden" name="buyer_timezone" :value="tz">

        {{-- Top bar: back, "question x of y", progress --}}
        <div x-show="step > 0" x-cloak class="pb-6">
            <div class="flex items-center justify-between gap-3">
                <button type="button" @click="back()" class="inline-flex items-center gap-2 min-h-11 px-4 rounded-2xl bg-white hover:bg-stone-100 text-slate-900 font-black text-sm border border-stone-300 cursor-pointer">
                    ← <span>{{ $t('পেছনে', 'Back') }}</span>
                </button>
                <span class="px-3 py-1.5 rounded-full text-xs font-black bg-rose-100 text-rose-900 border border-rose-200"
                      x-text="isEn ? ('Question ' + step + ' of ' + totalSteps) : ('প্রশ্ন ' + toBn(step) + ' / ' + toBn(totalSteps))"></span>
            </div>
            <div class="w-full h-2.5 bg-stone-200 rounded-full overflow-hidden mt-4" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full bg-gradient-to-r from-rose-600 to-amber-500 transition-all duration-300 rounded-full" :style="'width: ' + progress + '%'"></div>
            </div>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm" role="alert">
                <p class="font-bold">{{ $t('একটু ঠিক করে দিন:', 'Just fix this:') }}</p>
                <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- STEP 0: welcome --}}
        <section x-show="step === 0" class="text-center py-6 sm:py-10 space-y-6">
            <div class="flex items-center justify-center gap-2">
                <x-market-flag :code="$market['code']" class="w-10 h-7" />
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $isEnglish ? 'bn' : 'en') }}" class="text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-white text-slate-700">{{ $isEnglish ? 'বাংলায়' : 'English' }}</a>
            </div>
            <h1 class="text-3xl sm:text-5xl font-black text-slate-900 leading-tight">
                {{ $isEnglish ? 'What property do you want in ' . $market['name']['en'] . '?' : $market['name']['bn_in'] . ' কেমন প্রপার্টি চান?' }}
            </h1>
            <p class="text-base sm:text-xl font-bold text-slate-600 max-w-2xl mx-auto">
                {{ $t('কয়েকটা ছোট প্রশ্ন, প্রতিটায় একটা ট্যাপ। তারপর আপনার সাথে মিলে যায় এমন প্রপার্টি আমরাই খুঁজে পাঠাব — ফ্রিতে, কোনো বাধ্যবাধকতা ছাড়া।', "A few short questions, one tap each. Then we'll find properties that fit you and send them over — free, no strings attached.") }}
            </p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-left">
                @foreach([['১', $t('একটা করে প্রশ্ন', 'One question at a time'), $t('শুধু পছন্দেরটায় ট্যাপ করুন।', 'Just tap what fits.')], ['২', $t('না জানলে স্কিপ', 'Not sure? Skip'), $t('উদ্দেশ্য ছাড়া সবই স্কিপ করা যায়।', 'Everything except your goal can be skipped.')], ['৩', $t('নম্বর গোপন থাকবে', 'Your number stays private'), $t('স্প্যাম কল বা দালালের ঝামেলা নেই।', 'No spam calls, no middlemen.')]] as [$n, $h, $p])
                    <div class="bg-white p-5 rounded-2xl border border-stone-200">
                        <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-900 font-black flex items-center justify-center">{{ $isEnglish ? $loop->iteration : $n }}</div>
                        <h2 class="mt-2 font-black text-slate-900">{{ $h }}</h2>
                        <p class="text-sm text-slate-600 mt-1">{{ $p }}</p>
                    </div>
                @endforeach
            </div>
            <button type="button" @click="go(1)" class="inline-flex items-center gap-3 px-10 py-4 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-black text-lg sm:text-xl shadow-lg shadow-rose-900/20 cursor-pointer">
                {{ $t('শুরু করি', "Let's start") }} →
            </button>
            <p class="text-xs font-bold text-slate-500">⏱ {{ $t('লাগবে ১ মিনিটের মতো', 'Takes about a minute') }}</p>
        </section>

        {{-- STEP 1: purpose --}}
        <section x-show="step === 1" x-cloak class="space-y-5">
            <div>
                <p class="{{ $kicker }}">{{ $t('ধাপ ১ • উদ্দেশ্য', 'Step 1 • Your goal') }}</p>
                <h2 class="{{ $q }}">{{ $t('আসসালামু আলাইকুম! ' . $market['name']['bn_in'] . ' কেন কিনতে চাইছেন?', 'Hi there! Why are you buying in ' . $mName . '?') }}</h2>
                <p class="{{ $hint }}">{{ $t('যেটা সবচেয়ে বেশি মেলে সেটায় ট্যাপ করুন।', 'Tap the one that fits best.') }}</p>
            </div>
            <p x-show="needPurpose && !purpose" x-cloak class="text-sm font-bold text-red-700" role="alert">{{ $t('এই একটা প্রশ্নের উত্তর দিতেই হবে — বাকিগুলো স্কিপ করা যায়।', 'This one is needed — the rest can be skipped.') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($purposes as $value => [$icon, $label, $desc])
                    <label class="{{ $card }}">
                        <input type="radio" name="purpose" value="{{ $value }}" class="sr-only" x-model="purpose" @change="pick(2)" @checked(old('purpose') === $value)>
                        <span class="text-3xl" aria-hidden="true">{{ $icon }}</span>
                        <span><span class="block text-lg font-black text-slate-900">{{ $label }}</span><span class="block text-sm text-slate-600">{{ $desc }}</span></span>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- STEP 2: cities --}}
        <section x-show="step === 2" x-cloak class="space-y-5">
            <div>
                <p class="{{ $kicker }}">{{ $t('ধাপ ২ • শহর', 'Step 2 • City') }}</p>
                <h2 class="{{ $q }}">{{ $t('কোন শহরে খুঁজব?', 'Which city should we look in?') }}</h2>
                <p class="{{ $hint }}">{{ $t('একাধিক বাছতে পারেন। ঠিক না করলে স্কিপ করুন, আমরা সাজেস্ট করব।', "Pick as many as you like. Not sure? Skip — we'll suggest some.") }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($market['cities'] as $names)
                    <label class="{{ $chip }} !text-base !min-h-12 !px-5"><input type="checkbox" name="cities[]" value="{{ $names['en'] }}" class="sr-only" @checked(in_array($names['en'], old('cities', []), true))>📍 {{ $names[$isEnglish ? 'en' : 'bn'] }}</label>
                @endforeach
            </div>
        </section>

        {{-- STEP 3: budget --}}
        <section x-show="step === 3" x-cloak class="space-y-5">
            <div>
                <p class="{{ $kicker }}">{{ $t('ধাপ ৩ • বাজেট', 'Step 3 • Budget') }}</p>
                <h2 class="{{ $q }}">{{ $t('সর্বোচ্চ কত পর্যন্ত খরচ করতে চান?', 'How much do you want to spend, max?') }} <span class="text-slate-400 text-lg">({{ $market['currency'] }})</span></h2>
                <p class="{{ $hint }}">{{ $t('মোটামুটি একটা অঙ্ক হলেই চলবে।', 'A rough figure is fine.') }}</p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($budgetSteps as $step)
                    <label class="{{ $card }} !items-center justify-center !p-4">
                        <input type="radio" name="max_budget" value="{{ $step }}" class="sr-only" @change="pick(4)" @checked((int) old('max_budget') === $step)>
                        <span class="text-center"><span class="block text-xs font-bold text-slate-500">{{ $t('সর্বোচ্চ', 'Up to') }}</span><span class="block text-lg font-black text-slate-900">{{ $symbol }}{{ number_format($step) }}</span></span>
                    </label>
                @endforeach
                <label class="{{ $card }} !items-center justify-center !p-4">
                    <input type="radio" name="max_budget" value="" class="sr-only" @change="pick(4)" @checked(old('max_budget') === null || old('max_budget') === '')>
                    <span class="text-center font-black text-slate-700">🤔 {{ $t('এখনো ঠিক করিনি', 'Not decided yet') }}</span>
                </label>
            </div>
        </section>

        {{-- STEP 4: rooms, status, extras --}}
        <section x-show="step === 4" x-cloak class="space-y-6">
            <div>
                <p class="{{ $kicker }}">{{ $t('ধাপ ৪ • কেমন বাসা', 'Step 4 • The home') }}</p>
                <h2 class="{{ $q }}">{{ $t('কেমন বাসা চাই?', 'What kind of place?') }}</h2>
                <p class="{{ $hint }}">{{ $t('যা যা মেলে সব বাছুন — বা স্কিপ।', 'Pick everything that fits — or skip.') }}</p>
            </div>
            @if($market['room_format'] === 'plus_one')
                <div>
                    <p class="font-black text-slate-900">{{ $t('কয় রুম?', 'How many rooms?') }}</p>
                    <p class="text-xs text-slate-500 mb-2">{{ $t('তুরস্কে লেখে এভাবে: ২+১ মানে ২ বেডরুম + ১ লিভিং রুম', 'Turkish style: 2+1 means 2 bedrooms + 1 living room') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['1+1', '2+1', '3+1', '4+1'] as $format)
                            <label class="{{ $chip }}"><input type="checkbox" name="room_formats[]" value="{{ $format }}" class="sr-only" @checked(in_array($format, old('room_formats', []), true))>{{ $format }}</label>
                        @endforeach
                    </div>
                </div>
            @else
                <div>
                    <p class="font-black text-slate-900 mb-2">{{ $t('কয়টা বেডরুম?', 'How many bedrooms?') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach([1, 2, 3, 4] as $beds)
                            <label class="{{ $chip }}"><input type="checkbox" name="bedrooms[]" value="{{ $beds }}" class="sr-only" @checked(in_array($beds, array_map('intval', old('bedrooms', [])), true))>🛏 {{ $beds }}{{ $beds === 4 ? '+' : '' }}</label>
                        @endforeach
                    </div>
                </div>
            @endif
            <div>
                <p class="font-black text-slate-900 mb-2">{{ $t('রেডি না নির্মাণাধীন?', 'Ready or still being built?') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($completion as $value => $label)
                        <label class="{{ $chip }}"><input type="checkbox" name="completion[]" value="{{ $value }}" class="sr-only" @checked(in_array($value, old('completion', []), true))>{{ $label }}</label>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="font-black text-slate-900 mb-2">{{ $t('আর কিছু লাগবে?', 'Anything else you need?') }}</p>
                <div class="flex flex-wrap gap-2">
                    @if($market['code'] === 'TR')
                        <label class="{{ $chip }}"><input type="checkbox" name="citizenship_required" value="1" class="sr-only" @checked(old('citizenship_required'))>🛂 {{ $t('নাগরিকত্ব যোগ্য হতে হবে', 'Must be citizenship eligible') }}</label>
                    @endif
                    <label class="{{ $chip }}"><input type="checkbox" name="installment_required" value="1" class="sr-only" @checked(old('installment_required'))>💳 {{ $t('কিস্তিতে দিতে চাই', 'I want to pay in installments') }}</label>
                </div>
            </div>
        </section>

        {{-- STEP 5: timeline --}}
        <section x-show="step === 5" x-cloak class="space-y-5">
            <div>
                <p class="{{ $kicker }}">{{ $t('ধাপ ৫ • সময়', 'Step 5 • Timing') }}</p>
                <h2 class="{{ $q }}">{{ $t('কবে নাগাদ কিনতে চান?', 'When are you thinking of buying?') }}</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach($timelines as $value => [$icon, $label])
                    <label class="{{ $card }} !items-center">
                        <input type="radio" name="purchase_timeline" value="{{ $value }}" class="sr-only" @change="pick(6)" @checked(old('purchase_timeline', 'within_6_months') === $value)>
                        <span class="text-2xl" aria-hidden="true">{{ $icon }}</span><span class="text-lg font-black text-slate-900">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </section>

        {{-- STEP 6: contact --}}
        <section x-show="step === 6" x-cloak class="space-y-5">
            <div>
                <p class="{{ $kicker }}">{{ $t('শেষ ধাপ • যোগাযোগ', 'Last step • Contact') }}</p>
                <h2 class="{{ $q }}">{{ $t('মিলে গেলে কোথায় জানাব?', 'Where should we reach you when we find a match?') }}</h2>
                <p class="{{ $hint }}">{{ $t('নম্বরটা শুধু আমরাই দেখব।', 'Only our team sees your number.') }}</p>
            </div>
            <p x-show="contactError" x-cloak class="text-sm font-bold text-red-700" role="alert">{{ $t('নাম আর নম্বরটা দিন, তাহলেই হবে।', 'Just add your name and number and you are done.') }}</p>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-4">
                <div>
                    <label for="buyer_name" class="block text-sm font-bold text-slate-800 mb-1">{{ $t('আপনার নাম', 'Your name') }} *</label>
                    <input id="buyer_name" name="buyer_name" x-model="name" required autocomplete="name" class="w-full min-h-12 px-3 rounded-xl border border-slate-300 text-base">
                </div>
                <div>
                    <label for="local_phone" class="block text-sm font-bold text-slate-800 mb-1">{{ $t('WhatsApp / ফোন নম্বর', 'WhatsApp / phone') }} *</label>
                    <div class="flex gap-2">
                        <select x-model="dial" aria-label="{{ $t('দেশের কোড', 'Country code') }}" class="min-h-12 w-32 shrink-0 px-2 rounded-xl border border-slate-300 bg-white text-sm">
                            @foreach($dialCodes as [$iso, $cname, $code])
                                <option value="{{ $iso }}|{{ $code }}|{{ $cname }}">{{ $iso }} {{ $code }}</option>
                            @endforeach
                        </select>
                        <input id="local_phone" name="local_phone" x-model="local" type="tel" inputmode="tel" required autocomplete="tel-national" class="flex-1 min-w-0 min-h-12 px-3 rounded-xl border border-slate-300 text-base">
                    </div>
                    <p class="text-xs text-slate-500 mt-1">{{ $t('আপনি এখন আছেন:', 'You are in:') }} <span class="font-semibold" x-text="country"></span></p>
                </div>
                <div>
                    <p class="block text-sm font-bold text-slate-800 mb-1">{{ $t('কোথায় মেসেজ দিলে সুবিধা?', 'Where should we message you?') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['whatsapp' => 'WhatsApp', 'imo' => 'IMO', 'telegram' => 'Telegram', 'email' => 'Email', 'phone' => $t('ফোন কল', 'Phone call')] as $value => $label)
                            <label class="{{ $chip }}"><input type="radio" name="contact_channel" value="{{ $value }}" class="sr-only" @checked(old('contact_channel', 'whatsapp') === $value)>{{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="buyer_email" class="block text-sm font-bold text-slate-800 mb-1">{{ $t('ইমেইল (না দিলেও চলবে)', 'Email (optional)') }}</label>
                    <input id="buyer_email" name="buyer_email" type="email" value="{{ old('buyer_email') }}" autocomplete="email" class="w-full min-h-12 px-3 rounded-xl border border-slate-300 text-base">
                </div>
                <div>
                    <label for="notes" class="block text-sm font-bold text-slate-800 mb-1">{{ $t('আর কিছু বলতে চান? (না দিলেও চলবে)', 'Anything else? (optional)') }}</label>
                    <textarea id="notes" name="notes" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-base" placeholder="{{ $t('যেমন: সমুদ্রের কাছে, মেট্রোর কাছে, পরিবারের জন্য', 'e.g. near the sea, near the metro, for family') }}">{{ old('notes') }}</textarea>
                </div>
            </div>
            <button type="submit" class="w-full min-h-14 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-black text-lg shadow-lg shadow-rose-900/20 cursor-pointer">{{ $t('পাঠিয়ে দিন ✓', 'Send it ✓') }}</button>
            <x-intl-legal-disclaimer compact />
        </section>

        {{-- Bottom bar: skip / next (steps 2–5) --}}
        <div x-show="step >= 1 && step <= 5" x-cloak class="mt-8 pt-5 border-t border-stone-200 flex items-center justify-between gap-3">
            <button type="button" @click="go(step + 1)" x-show="step >= 2" class="min-h-11 px-4 rounded-2xl bg-stone-100 hover:bg-stone-200 text-slate-700 font-extrabold text-sm border border-stone-200 cursor-pointer">{{ $t('স্কিপ', 'Skip') }} →</button>
            <span x-show="step < 2"></span>
            <button type="button" @click="next()" class="min-h-12 px-8 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white font-black cursor-pointer">{{ $t('পরের প্রশ্ন', 'Next') }} →</button>
        </div>
    </form>
</div>
@endsection

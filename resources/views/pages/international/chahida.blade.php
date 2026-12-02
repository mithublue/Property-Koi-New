@extends('layouts.app')

@section('content')
@php
    $isEnglish = app()->getLocale() === 'en';
    $t = fn (string $bn, string $en): string => $isEnglish ? $en : $bn;
    $purposes = [
        'citizenship' => ['🛂', $t('নাগরিকত্ব / পাসপোর্ট', 'Citizenship / passport')],
        'residence' => ['🏠', $t('রেসিডেন্স পারমিট', 'Residence permit')],
        'rental_income' => ['💵', $t('ডলারে ভাড়া আয়', 'Rental income')],
        'study' => ['🎓', $t('সন্তানের পড়াশোনা', "Children's study")],
        'own_use' => ['🌴', $t('নিজে থাকা / ছুটি', 'Live / holiday home')],
    ];
    $completion = ['ready' => $t('রেডি', 'Ready'), 'under_construction' => $t('নির্মাণাধীন', 'Under construction'), 'off_plan' => $t('অফ-প্ল্যান', 'Off-plan')];
    $timelines = ['asap' => $t('যত দ্রুত সম্ভব', 'As soon as possible'), 'within_3_months' => $t('৩ মাসের মধ্যে', 'Within 3 months'), 'within_6_months' => $t('৬ মাসের মধ্যে', 'Within 6 months'), 'within_1_year' => $t('১ বছরের মধ্যে', 'Within 1 year'), 'just_exploring' => $t('শুধু জানতে চাই', 'Just exploring')];
    $dialCodes = [['BD', 'Bangladesh', '+880'], ['SA', 'Saudi Arabia', '+966'], ['AE', 'UAE', '+971'], ['QA', 'Qatar', '+974'], ['KW', 'Kuwait', '+965'], ['OM', 'Oman', '+968'], ['BH', 'Bahrain', '+973'], ['MY', 'Malaysia', '+60'], ['SG', 'Singapore', '+65'], ['TR', 'Turkey', '+90'], ['GB', 'United Kingdom', '+44'], ['IT', 'Italy', '+39'], ['US', 'USA', '+1'], ['CA', 'Canada', '+1'], ['AU', 'Australia', '+61']];
    $chip = 'cursor-pointer select-none inline-flex items-center gap-1.5 min-h-11 px-4 rounded-full border text-sm font-semibold transition has-checked:bg-rose-600 has-checked:text-white has-checked:border-rose-600 bg-white text-slate-700 border-slate-300 hover:border-rose-400 has-focus-visible:ring-2 has-focus-visible:ring-rose-400';
@endphp

<div class="bg-slate-50 pb-24">
    @if($isPreview)
        <div class="bg-amber-500 text-amber-950 text-center text-xs font-bold py-2 px-4">👁 {{ $t('প্রিভিউ — শুধু অ্যাডমিন দেখছেন', 'Preview — admins only') }}</div>
    @endif

    <div class="max-w-2xl mx-auto px-4 pt-6">
        <div class="flex items-center gap-2 mb-2">
            <x-market-flag :code="$market['code']" class="w-8 h-5" />
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $isEnglish ? 'bn' : 'en') }}" class="ml-auto text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-white text-slate-700">{{ $isEnglish ? 'বাংলায়' : 'English' }}</a>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
            {{ $isEnglish ? 'What property do you want in ' . $market['name']['en'] . '?' : $market['name']['bn_in'] . ' কেমন প্রপার্টি চান?' }}
        </h1>
        <p class="mt-2 text-slate-600">{{ $t('১ মিনিটে জানান। মিলে গেলে আমরা লিস্টিং পাঠাব — ফ্রি, কোনো বাধ্যবাধকতা নেই।', 'Takes 1 minute. We send matching listings — free, no obligation.') }}</p>

        @if($errors->any())
            <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm" role="alert">
                <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('intl.chahida.store', $market['slug']) }}" class="mt-5 space-y-5"
              x-data="{ dial: 'BD|+880|Bangladesh', local: '{{ old('local_phone') }}',
                        get phone() { const d = this.local.replace(/[^0-9]/g, '').replace(/^0+/, ''); return d ? this.dial.split('|')[1] + d : ''; },
                        get country() { return this.dial.split('|')[2]; },
                        tz: (() => { try { return Intl.DateTimeFormat().resolvedOptions().timeZone } catch (e) { return '' } })(),
                        init() { const map = { 'Asia/Riyadh': 'SA', 'Asia/Dubai': 'AE', 'Asia/Qatar': 'QA', 'Asia/Kuwait': 'KW', 'Asia/Muscat': 'OM', 'Asia/Bahrain': 'BH', 'Asia/Kuala_Lumpur': 'MY', 'Asia/Singapore': 'SG', 'Europe/Istanbul': 'TR', 'Europe/London': 'GB', 'Europe/Rome': 'IT' };
                                 const iso = map[this.tz]; if (iso) { const o = Array.from(this.$el.querySelectorAll('option')).find(x => x.value.startsWith(iso + '|')); if (o) this.dial = o.value; } } }">
            @csrf
            <input type="hidden" name="buyer_phone" :value="phone">
            <input type="hidden" name="buyer_country" :value="country">
            <input type="hidden" name="buyer_timezone" :value="tz">

            <fieldset class="bg-white border border-slate-200 rounded-2xl p-4">
                <legend class="px-1 text-sm font-extrabold text-slate-900">১. {{ $t('মূল উদ্দেশ্য কী?', 'Main goal?') }} *</legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2">
                    @foreach($purposes as $value => [$icon, $label])
                        <label class="{{ $chip }} !rounded-xl justify-start">
                            <input type="radio" name="purpose" value="{{ $value }}" class="sr-only" @checked(old('purpose') === $value) required>
                            <span aria-hidden="true">{{ $icon }}</span>{{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="bg-white border border-slate-200 rounded-2xl p-4">
                <legend class="px-1 text-sm font-extrabold text-slate-900">২. {{ $t('কোন শহরে?', 'Which city?') }} <span class="font-normal text-slate-500">({{ $t('একাধিক বাছাই করা যায়', 'pick any') }})</span></legend>
                <div class="flex flex-wrap gap-2 mt-2">
                    @foreach($market['cities'] as $names)
                        <label class="{{ $chip }}"><input type="checkbox" name="cities[]" value="{{ $names['en'] }}" class="sr-only" @checked(in_array($names['en'], old('cities', []), true))>{{ $names[$isEnglish ? 'en' : 'bn'] }}</label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                <legend class="px-1 text-sm font-extrabold text-slate-900">৩. {{ $t('বাজেট ও রুম', 'Budget & rooms') }}</legend>
                <div>
                    <label for="max_budget" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('সর্বোচ্চ বাজেট', 'Max budget') }} ({{ $market['currency'] }})</label>
                    <select id="max_budget" name="max_budget" class="w-full min-h-11 px-3 rounded-xl border border-slate-300 bg-white text-sm">
                        <option value="">{{ $t('এখনো ঠিক করিনি', 'Not decided yet') }}</option>
                        @foreach($budgetSteps as $step)
                            <option value="{{ $step }}" @selected((int) old('max_budget') === $step)>{{ $t('সর্বোচ্চ', 'Up to') }} {{ config('markets.currencies.' . $market['currency'] . '.symbol', $market['currency']) }}{{ number_format($step) }}</option>
                        @endforeach
                    </select>
                </div>
                @if($market['room_format'] === 'plus_one')
                    <div>
                        <p class="text-xs font-semibold text-slate-700 mb-1">{{ $t('রুম (১+১ = ১ বেডরুম + ১ লিভিং)', 'Rooms (1+1 = 1 bedroom + 1 living room)') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach(['1+1', '2+1', '3+1', '4+1'] as $format)
                                <label class="{{ $chip }}"><input type="checkbox" name="room_formats[]" value="{{ $format }}" class="sr-only" @checked(in_array($format, old('room_formats', []), true))>{{ $format }}</label>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div>
                        <p class="text-xs font-semibold text-slate-700 mb-1">{{ $t('বেডরুম', 'Bedrooms') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach([1, 2, 3, 4] as $beds)
                                <label class="{{ $chip }}"><input type="checkbox" name="bedrooms[]" value="{{ $beds }}" class="sr-only" @checked(in_array($beds, array_map('intval', old('bedrooms', [])), true))>{{ $beds }}{{ $beds === 4 ? '+' : '' }}</label>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div>
                    <p class="text-xs font-semibold text-slate-700 mb-1">{{ $t('অবস্থা', 'Status') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($completion as $value => $label)
                            <label class="{{ $chip }}"><input type="checkbox" name="completion[]" value="{{ $value }}" class="sr-only" @checked(in_array($value, old('completion', []), true))>{{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($market['code'] === 'TR')
                    <label class="{{ $chip }}"><input type="checkbox" name="citizenship_required" value="1" class="sr-only" @checked(old('citizenship_required'))>🛂 {{ $t('শুধু নাগরিকত্ব যোগ্য', 'Citizenship eligible only') }}</label>
                    @endif
                    <label class="{{ $chip }}"><input type="checkbox" name="installment_required" value="1" class="sr-only" @checked(old('installment_required'))>💳 {{ $t('কিস্তি লাগবে', 'Need installments') }}</label>
                </div>
                <div>
                    <label for="timeline" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('কবে কিনতে চান?', 'When do you plan to buy?') }}</label>
                    <select id="timeline" name="purchase_timeline" class="w-full min-h-11 px-3 rounded-xl border border-slate-300 bg-white text-sm">
                        @foreach($timelines as $value => $label)
                            <option value="{{ $value }}" @selected(old('purchase_timeline', 'within_6_months') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </fieldset>

            <fieldset class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
                <legend class="px-1 text-sm font-extrabold text-slate-900">৪. {{ $t('যোগাযোগ', 'Contact') }}</legend>
                <div>
                    <label for="buyer_name" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('আপনার নাম', 'Your name') }} *</label>
                    <input id="buyer_name" name="buyer_name" value="{{ old('buyer_name') }}" required autocomplete="name" class="w-full min-h-11 px-3 rounded-xl border border-slate-300 text-sm">
                </div>
                <div>
                    <label for="local_phone" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('WhatsApp / ফোন নম্বর', 'WhatsApp / phone') }} *</label>
                    <div class="flex gap-2">
                        <select x-model="dial" aria-label="{{ $t('দেশের কোড', 'Country code') }}" class="min-h-11 w-32 shrink-0 px-2 rounded-xl border border-slate-300 bg-white text-sm">
                            @foreach($dialCodes as [$iso, $name, $code])
                                <option value="{{ $iso }}|{{ $code }}|{{ $name }}">{{ $iso }} {{ $code }}</option>
                            @endforeach
                        </select>
                        <input id="local_phone" name="local_phone" x-model="local" type="tel" inputmode="tel" required autocomplete="tel-national" class="flex-1 min-w-0 min-h-11 px-3 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">{{ $t('আপনি এখন থাকেন:', 'You live in:') }} <span class="font-semibold" x-text="country"></span></p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="buyer_email" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('ইমেইল (ঐচ্ছিক)', 'Email (optional)') }}</label>
                        <input id="buyer_email" name="buyer_email" type="email" value="{{ old('buyer_email') }}" autocomplete="email" class="w-full min-h-11 px-3 rounded-xl border border-slate-300 text-sm">
                    </div>
                    <div>
                        <label for="contact_channel" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('কোথায় জানাবো?', 'Contact me on') }}</label>
                        <select id="contact_channel" name="contact_channel" class="w-full min-h-11 px-3 rounded-xl border border-slate-300 bg-white text-sm">
                            @foreach(['whatsapp' => 'WhatsApp', 'imo' => 'IMO', 'telegram' => 'Telegram', 'email' => 'Email', 'phone' => $t('ফোন কল', 'Phone call')] as $value => $label)
                                <option value="{{ $value }}" @selected(old('contact_channel', 'whatsapp') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1">{{ $t('আর কিছু? (ঐচ্ছিক)', 'Anything else? (optional)') }}</label>
                    <textarea id="notes" name="notes" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm" placeholder="{{ $t('যেমন: সমুদ্রের কাছে, মেট্রোর কাছে, পরিবারের জন্য', 'e.g. near the sea, near metro, for family') }}">{{ old('notes') }}</textarea>
                </div>
            </fieldset>

            <button type="submit" class="w-full min-h-12 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-sm">{{ $t('চাহিদা জমা দিন', 'Submit my request') }}</button>
            <x-intl-legal-disclaimer compact />
        </form>
    </div>
</div>
@endsection

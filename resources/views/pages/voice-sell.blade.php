@extends('layouts.app', ['seo' => $seo])

@php
    $en = app()->getLocale() === 'en';
    $waText = urlencode($en
        ? 'Hi PropertyKoi! I want to sell my property via voice note.'
        : 'আসসালামু আলাইকুম PropertyKoi! আমি ভয়েসে আমার প্রপার্টির তথ্য দিয়ে বিক্রি করতে চাই।');
    $waFallbackUrl = "https://wa.me/{$adminWaDigits}?text={$waText}";
@endphp

@push('styles')
<style>
    /* Voice-First Editorial Styling & Film Grain Accent */
    .pk-voice-shell {
        background: #0b110f;
        color: #f3efe6;
        position: relative;
        overflow-x: clip;
    }
    .pk-grain {
        position: fixed;
        inset: 0;
        pointer-events: none;
        z-index: 40;
        opacity: 0.04;
        background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
    }
    .pk-paper-card {
        background: #f7f4ec;
        color: #121513;
        border-radius: 36px;
    }
    @media (max-width: 767px) {
        .pk-paper-card {
            border-radius: 24px;
        }
    }
    .pk-chip input:checked + span {
        background: #065f46;
        color: #ffffff;
        border-color: #065f46;
        box-shadow: 0 4px 12px rgba(6, 95, 70, 0.25);
    }
    /* Waveform bars */
    .pk-wave {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 3px;
        height: 54px;
        padding: 0 4px;
    }
    .pk-wave i {
        display: block;
        flex: 1;
        min-width: 3px;
        max-width: 6px;
        height: 6px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.22);
        transition: height 75ms ease, background-color 150ms ease;
    }
    .pk-wave.recording i {
        background: #34d399;
    }
    /* Pulse animation for record button */
    @keyframes pkPulseRing {
        0% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.55); }
        70% { box-shadow: 0 0 0 18px rgba(225, 29, 72, 0); }
        100% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0); }
    }
    .pk-rec-active {
        animation: pkPulseRing 1.5s infinite;
    }
    /* Bengali numbered counter for sticky checklist */
    .pk-guide-list {
        counter-reset: gcount;
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .pk-guide-list li {
        counter-increment: gcount;
        position: relative;
        padding-left: 3rem;
    }
    .pk-guide-list li::before {
        content: counter(gcount, {{ $en ? 'decimal' : 'bengali' }});
        position: absolute;
        left: 0;
        top: 1.05rem;
        width: 2rem;
        height: 2rem;
        border-radius: 9999px;
        background: #f5f1e8;
        color: #44403c;
        border: 1px solid #d6d3cd;
        font-weight: 800;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .pk-guide-list li:first-child::before {
        top: 0.25rem;
    }
    /* Accessible dark-red / high-contrast error states */
    .pk-field-bad input,
    .pk-field-bad textarea,
    .pk-field-bad .pk-recorder-box {
        border-color: #be123c !important;
        box-shadow: 0 0 0 3px rgba(190, 18, 60, 0.15);
    }
    /* Subtle honeypot offscreen without tabbing */
    .pk-hp {
        position: absolute;
        left: -9999px;
        width: 1px;
        height: 1px;
        overflow: hidden;
        opacity: 0;
    }
</style>
@endpush

@section('content')
<div class="pk-voice-shell min-h-screen pb-16">
    <div class="pk-grain" aria-hidden="true"></div>

    <!-- 1. FORM-FIRST EDITORIAL HERO (Short height so conversion card peeks above the fold) -->
    <section class="relative pt-10 pb-14 sm:pt-14 sm:pb-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <!-- Ambient Radial Glow -->
        <div class="absolute -top-24 left-1/2 -translate-x-1/2 w-[780px] h-[340px] bg-emerald-500/15 blur-[110px] rounded-full pointer-events-none" aria-hidden="true"></div>

        <div class="relative z-10 max-w-4xl">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-bold text-emerald-300 mb-5">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>{{ $en ? 'Direct Owner Property Selling • Verified Buyer Network' : 'সরাসরি মালিকের প্রপার্টি বিক্রয় সেবা • ঢাকা ও সারা বাংলাদেশ' }}</span>
            </div>

            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight text-white leading-[1.14] m-0">
                @if($en)
                    Sell Your Property <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-300 via-teal-200 to-amber-300">Without Long Forms</span>
                @else
                    সহজে প্রপার্টি বিক্রয় করুন — <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-300 via-teal-200 to-amber-300">জটিল ফর্ম ছাড়াই</span>
                @endif
            </h1>

            <p class="mt-4 sm:mt-5 text-base sm:text-lg font-medium text-slate-100 leading-relaxed max-w-2xl">
                @if($en)
                    Skip tedious 25-field property listing forms. Share a quick audio message or brief note with photos—PropertyKoi Desk builds your verified profile and matches it directly with active registered buyers and NRBs.
                @else
                    একগাদা তথ্য লিখে সময় নষ্ট করার দরকার নেই। মাত্র ২ মিনিটে মুখে কথা বলে (অডিও রেকর্ডে) অথবা সংক্ষেপে লিখে প্রপার্টির তথ্য ও ছবি পাঠান। প্রপার্টি কই টিম ভেরিফায়েড প্রোফাইল তৈরি করে প্রকৃত ও বাজেট-যাচাইকৃত ক্রেতার কাছে পৌঁছে দেবে।
                @endif
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <a href="#voice-submit"
                   class="px-6 py-3.5 rounded-full bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-sm shadow-lg shadow-emerald-500/25 transition inline-flex items-center gap-2">
                    <span>🏠</span>
                    <span>{{ $en ? 'Submit Property Info' : 'তথ্য জমা শুরু করুন' }} &darr;</span>
                </a>
                <a href="#promise"
                   class="px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-sm border border-white/25 transition inline-flex items-center gap-2">
                    <span>{{ $en ? 'Privacy Policy' : 'প্রাইভেসি পলিসি দেখুন' }}</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. MAIN CONVERSION CARD + STICKY GUIDE (#voice-submit) -->
    <section id="voice-submit" class="relative z-10 px-3 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <div class="pk-paper-card p-5 sm:p-8 lg:p-12 shadow-2xl border border-stone-200/80">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

                <!-- LEFT: FAST SUBMISSION FORM (7 cols on lg) -->
                <div class="lg:col-span-7" x-data="voiceSellStudio({
                    storeUrl: '{{ route('voice-sell.store') }}',
                    mediaUrl: '{{ route('voice-sell.media') }}',
                    finishUrl: '{{ route('voice-sell.finish') }}',
                    csrfToken: '{{ csrf_token() }}',
                    waDigits: '{{ $adminWaDigits }}',
                    isEn: {{ $en ? 'true' : 'false' }}
                })">
                    <!-- Success / Done View -->
                    <div x-show="submitted" x-cloak class="py-8 sm:py-12 text-center space-y-5">
                        <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto text-3xl shadow-xs">
                            ✅
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-slate-900">
                            <span x-text="isEn ? ('Thank you, ' + firstName + '! Your submission is confirmed.') : ('ধন্যবাদ, ' + firstName + '! আপনার তথ্য সফলভাবে জমা হয়েছে।')"></span>
                        </h2>

                        <template x-if="failedUploads > 0">
                            <p class="text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 inline-block">
                                <span x-text="isEn ? (failedUploads + ' file(s) could not be uploaded. You may share them on WhatsApp with your reference ID.') : (toBn(failedUploads) + 'টি ফাইল আপলোড হতে পারেনি। অনুগ্রহ করে রেফারেন্স কোডসহ হোয়াটসঅ্যাপে পাঠিয়ে দিন।')"></span>
                            </p>
                        </template>

                        <div class="space-y-1.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-600 block">
                                {{ $en ? 'Submission Reference ID' : 'প্রপার্টি ট্র্যাকিং কোড' }}
                            </span>
                            <div class="inline-block px-6 py-3 rounded-2xl bg-slate-900 text-emerald-300 font-mono text-2xl font-black tracking-wider shadow-md" x-text="refCode"></div>
                        </div>

                        <p class="text-sm sm:text-base font-medium text-slate-700 max-w-lg mx-auto leading-relaxed">
                            @if($en)
                                Our dedicated PropertyKoi Desk is reviewing your property details and cross-matching with registered buyer demands. We will contact you directly on WhatsApp shortly.
                            @else
                                প্রপার্টি কই-এর ভেরিফিকেশন ডেস্ক আপনার <span x-text="hasAudio ? 'অডিও বিবরণ' : 'প্রদত্ত তথ্য'"></span> পর্যালোচনা করে আমাদের নিবন্ধিত ক্রেতা চাহিদার (Chahida) সাথে ম্যাচ করছে। আমাদের প্রতিনিধি দ্রুত আপনার হোয়াটসঅ্যাপে যোগাযোগ করবেন।
                            @endif
                        </p>

                        <div class="pt-3 flex flex-wrap items-center justify-center gap-3">
                            <a :href="confirmationWaUrl" target="_blank" rel="noopener"
                               class="px-6 py-3.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md transition inline-flex items-center gap-2">
                                <span>💬</span>
                                <span>{{ $en ? 'Connect on WhatsApp' : 'সরাসরি হোয়াটসঅ্যাপে কথা বলুন' }}</span>
                            </a>
                            <button type="button" @click="resetForm()"
                                    class="px-5 py-3.5 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold text-sm transition cursor-pointer">
                                {{ $en ? 'Submit Another Property' : 'নতুন আরেকটি প্রপার্টি দিন' }}
                            </button>
                        </div>
                    </div>

                    <!-- Submission Form -->
                    <form x-show="!submitted" @submit.prevent="submitAll()" id="voice-sell-form" class="space-y-6" novalidate>
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100 px-3 py-1 rounded-full border border-emerald-200">
                                {{ $en ? 'Fast & Confidential Intake' : 'দ্রুত ও গোপনীয় আবেদন' }}
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-2.5">
                                {{ $en ? 'Tell Us About Your Property' : 'আপনার প্রপার্টির ব্যাপারে বলুন' }}
                            </h2>
                        </div>

                        <!-- Honeypot (Screen-reader & keyboard safe) -->
                        <div class="pk-hp" aria-hidden="true">
                            <label for="pk-website">Website</label>
                            <input type="text" id="pk-website" name="website" x-model="website" tabindex="-1" autocomplete="off">
                        </div>

                        <!-- 1. Optional Property Type Chips -->
                        <fieldset class="space-y-2.5">
                            <legend class="text-sm font-bold text-slate-800">
                                {{ $en ? 'Property Category (Optional)' : 'কোন ধরনের প্রপার্টি বিক্রি করতে চান? (ঐচ্ছিক)' }}
                            </legend>
                            <div class="flex flex-wrap gap-2">
                                @php
                                    $types = [
                                        ['val' => 'land',       'bn' => 'জমি / প্লট',       'en' => 'Land / Plot'],
                                        ['val' => 'flat',       'bn' => 'ফ্ল্যাট / অ্যাপার্টমেন্ট', 'en' => 'Flat / Apartment'],
                                        ['val' => 'building',   'bn' => 'বাড়ি / পূর্ণাঙ্গ ভবন',  'en' => 'House / Building'],
                                        ['val' => 'commercial', 'bn' => 'দোকান / কমার্শিয়াল', 'en' => 'Commercial Space'],
                                        ['val' => 'other',      'bn' => 'অন্যান্য',         'en' => 'Other'],
                                    ];
                                @endphp
                                @foreach($types as $t)
                                    <label class="pk-chip cursor-pointer">
                                        <input type="radio" name="property_type" value="{{ $t['val'] }}" x-model="propertyType" class="sr-only">
                                        <span class="inline-block px-4 py-2 rounded-full text-xs sm:text-sm font-bold bg-white text-slate-700 border border-slate-300 hover:border-emerald-600 transition select-none">
                                            {{ $en ? $t['en'] : $t['bn'] }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <!-- 2. Name & WhatsApp Number -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div :class="errors.name ? 'pk-field-bad' : ''">
                                <label for="seller_name" class="block text-sm font-bold text-slate-800 mb-1.5">
                                    {{ $en ? 'Owner / Contact Name *' : 'বিক্রেতা বা প্রতিনিধির নাম *' }}
                                </label>
                                <input id="seller_name" type="text" x-model="sellerName"
                                       placeholder="{{ $en ? 'e.g. Tariqul Hasan' : 'যেমন: তারিকুল হাসান' }}"
                                       class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-300 text-slate-900 text-sm font-semibold focus:outline-none focus:border-emerald-600 transition">
                                <p x-show="errors.name" x-text="errors.name" class="mt-1 text-xs font-bold text-rose-700"></p>
                            </div>

                            <div :class="errors.whatsapp ? 'pk-field-bad' : ''">
                                <label for="whatsapp_number" class="block text-sm font-bold text-slate-800 mb-1.5">
                                    {{ $en ? 'WhatsApp Number *' : 'হোয়াটসঅ্যাপ (WhatsApp) নম্বর *' }}
                                </label>
                                <div class="flex rounded-2xl overflow-hidden border border-slate-300 bg-white focus-within:border-emerald-600 transition">
                                    <span class="px-3.5 py-3 bg-slate-100 text-slate-800 font-bold text-sm border-r border-slate-300 select-none flex items-center">
                                        +880
                                    </span>
                                    <input id="whatsapp_number" type="tel" x-model="whatsappNumber"
                                           placeholder="1711XXXXXX"
                                           class="w-full px-3.5 py-3 text-slate-900 text-sm font-semibold focus:outline-none bg-transparent">
                                </div>
                                <p class="mt-1 text-xs font-medium text-slate-600">
                                    {{ $en ? 'Accepts Bengali digits (০-৯) or +country code for NRBs.' : 'বাংলা বা ইংরেজি যেকোনো সংখ্যায় দিন; প্রবাসীরা +কান্ট্রি কোডসহ লিখুন।' }}
                                </p>
                                <p x-show="errors.whatsapp" x-text="errors.whatsapp" class="mt-1 text-xs font-bold text-rose-700"></p>
                            </div>
                        </div>

                        <!-- Optional Email -->
                        <div>
                            <label for="seller_email" class="block text-sm font-bold text-slate-800 mb-1.5">
                                {{ $en ? 'Email Address (Optional)' : 'ইমেইল ঠিকানা (ঐচ্ছিক)' }}
                            </label>
                            <input id="seller_email" type="email" x-model="email"
                                   placeholder="name@example.com"
                                   class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-300 text-slate-900 text-sm font-semibold focus:outline-none focus:border-emerald-600 transition">
                            <p x-show="errors.email" x-text="errors.email" class="mt-1 text-xs font-bold text-rose-700"></p>
                        </div>

                        <!-- 3 & 4. PROGRESSIVE MODE SWITCH: VOICE STUDIO OR WRITTEN SUMMARY -->
                        <div :class="errors.voice ? 'pk-field-bad' : ''" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="text-sm font-bold text-slate-900">
                                    {{ $en ? 'Describe Your Property *' : 'প্রপার্টির বিবরণ দিন *' }}
                                </label>
                                <a href="#voice-guide" class="lg:hidden text-xs font-bold text-emerald-700 underline">
                                    {{ $en ? 'What to share' : 'কী কী বলবেন' }} &darr;
                                </a>
                            </div>

                            <!-- Mode Switcher Tabs -->
                            <div class="grid grid-cols-2 p-1 rounded-2xl bg-stone-200/80 border border-stone-300/70 gap-1">
                                <button type="button"
                                        @click="inputMode = 'voice'"
                                        class="py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer"
                                        :class="inputMode === 'voice' ? 'bg-slate-950 text-white shadow-sm' : 'text-slate-700 hover:text-slate-950'">
                                    <span>🎙️</span>
                                    <span>{{ $en ? 'Voice Note' : 'মুখে বলে দিন' }}</span>
                                    <span x-show="voiceClips.length > 0" x-cloak
                                          class="px-1.5 py-0.5 rounded-full bg-emerald-500/25 text-emerald-300 text-[11px] font-black"
                                          x-text="(isEn ? voiceClips.length : toBn(voiceClips.length)) + ' ✓'"></span>
                                </button>
                                <button type="button"
                                        @click="inputMode = 'text'"
                                        class="py-2.5 px-3 rounded-xl text-xs sm:text-sm font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer"
                                        :class="inputMode === 'text' ? 'bg-slate-950 text-white shadow-sm' : 'text-slate-700 hover:text-slate-950'">
                                    <span>✍️</span>
                                    <span>{{ $en ? 'Write Summary' : 'লিখে জানান' }}</span>
                                    <span x-show="textNote.trim().length > 0" x-cloak class="text-emerald-400 font-black">✓</span>
                                </button>
                            </div>

                            <!-- VOICE TAB -->
                            <div x-show="inputMode === 'voice'">
                                <!-- Helpful Multi-Voice Reassurance Pill -->
                                <div class="mb-3 px-3.5 py-2.5 rounded-2xl bg-emerald-50/90 border border-emerald-200/90 flex items-start sm:items-center gap-2.5 text-xs text-emerald-950 font-semibold leading-relaxed shadow-xs">
                                    <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0 mt-0.5 sm:mt-0">💡</span>
                                    <span>
                                        {{ $en
                                            ? 'No need to cover everything in one recording—feel free to send multiple short voice clips in parts.'
                                            : 'এক ভয়েসে সব কথা বলতে না পারলে কোনো সমস্যা নেই—ভেঙে ভেঙে আলাদা আলাদা ছোট ভয়েসেও পাঠাতে পারবেন।' }}
                                    </span>
                                </div>

                                <!-- In-App Browser Notice if FB/IG/Messenger WebView detected -->
                                <div x-show="isInAppBrowser" x-cloak class="mb-3 p-3 rounded-xl bg-amber-100 border border-amber-300 text-xs text-amber-950 font-semibold leading-relaxed">
                                    {{ $en
                                        ? 'In-app browser detected. If microphone recording is blocked by your app, use the audio upload, text tab, or WhatsApp option below.'
                                        : 'আপনি ফেসবুক বা মেসেঞ্জার অ্যাপের ভেতর থেকে ভিজিট করছেন। মাইক্রোফোন কাজ না করলে অডিও আপলোড, লিখে জানান ট্যাব অথবা হোয়াটসঅ্যাপ ব্যবহার করুন।' }}
                                </div>

                                <div class="pk-recorder-box bg-slate-950 text-white rounded-3xl p-5 sm:p-6 border border-slate-800 shadow-lg space-y-4">
                                    <div class="flex items-center gap-4 sm:gap-5">
                                        <!-- Morphing Record / Stop Button -->
                                        <button type="button"
                                                @click="toggleRecording()"
                                                :disabled="submitting || (!recording && voiceClips.length >= 10)"
                                                :aria-label="recording ? '{{ $en ? 'Stop audio recording' : 'অডিও রেকর্ডিং থামান' }}' : '{{ $en ? 'Start audio recording' : 'অডিও রেকর্ডিং শুরু করুন' }}'"
                                                class="w-16 h-16 sm:w-[74px] sm:h-[74px] rounded-full shrink-0 flex items-center justify-center transition cursor-pointer shadow-lg disabled:opacity-50"
                                                :class="recording ? 'bg-rose-600 hover:bg-rose-500 pk-rec-active' : 'bg-rose-600 hover:bg-rose-500'">
                                            <span x-show="!recording" class="w-6 h-6 rounded-full bg-white shadow-inner"></span>
                                            <span x-show="recording" x-cloak class="w-5 h-5 rounded-sm bg-white"></span>
                                        </button>

                                        <div class="flex-1 min-w-0 space-y-2">
                                            <div class="flex items-center justify-between text-xs font-bold">
                                                <span class="uppercase tracking-wider" :class="recording ? 'text-rose-400' : (hasAudio ? 'text-emerald-400' : 'text-slate-200')">
                                                    <span x-show="recording" x-cloak>{{ $en ? 'Recording Active...' : 'রেকর্ডিং চলছে...' }}</span>
                                                    <span x-show="!recording && hasAudio" x-cloak>
                                                        {{ $en ? 'Tap Red Button to Add Another Clip' : 'আরও বলতে চাইলে লাল বাটনে চাপ দিন' }}
                                                    </span>
                                                    <span x-show="!recording && !hasAudio">{{ $en ? 'Press Button & Describe' : 'বাটনে ট্যাপ করে বিবরণ বলুন' }}</span>
                                                </span>
                                                <span class="font-mono text-sm tabular-nums text-white" x-text="formattedTimer"></span>
                                            </div>

                                            <!-- 48-bar live animated waveform -->
                                            <div class="pk-wave" :class="recording ? 'recording' : ''" aria-hidden="true">
                                                <template x-for="(barH, idx) in waveBars" :key="idx">
                                                    <i :style="'height:' + barH + 'px'"></i>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Status / Mic Hint -->
                                    <p class="text-xs font-medium leading-relaxed m-0" :class="micError ? 'text-rose-300 font-semibold' : 'text-slate-200'" x-text="recorderHelpText"></p>

                                    <!-- Recorded / Uploaded Voice Clips Stack (Multiple Voice Support) -->
                                    <div x-show="voiceClips.length > 0" x-cloak class="pt-3 border-t border-slate-800 space-y-2.5">
                                        <div class="flex items-center justify-between text-xs font-bold text-emerald-300">
                                            <span>
                                                🎙️ <span x-text="isEn ? (voiceClips.length + ' Voice Clip(s) Ready') : (toBn(voiceClips.length) + 'টি ভয়েস যুক্ত হয়েছে')"></span>
                                            </span>
                                            <span class="font-mono text-slate-300" x-text="isEn ? ('Total ' + formattedTotalDuration) : ('মোট ' + formattedTotalDuration)"></span>
                                        </div>

                                        <div class="space-y-2">
                                            <template x-for="(clip, idx) in voiceClips" :key="clip.id">
                                                <div class="bg-slate-900/95 border border-slate-800 rounded-2xl p-3 space-y-2">
                                                    <div class="flex items-center justify-between gap-2 text-xs">
                                                        <div class="flex items-center gap-2 min-w-0">
                                                            <span class="px-2 py-0.5 rounded-lg bg-emerald-500/20 text-emerald-300 font-extrabold shrink-0"
                                                                  x-text="isEn ? ('Clip #' + (idx + 1)) : ('ভয়েস #' + toBn(idx + 1))"></span>
                                                            <span class="text-slate-300 font-mono font-bold shrink-0" x-text="formatSeconds(clip.durationSec)"></span>
                                                            <span class="text-slate-400 truncate" x-text="clip.label"></span>
                                                        </div>
                                                        <button type="button" @click="removeVoiceClip(idx)" :disabled="submitting"
                                                                class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white text-[11px] font-bold transition cursor-pointer shrink-0">
                                                            🗑️ {{ $en ? 'Remove' : 'মুছুন' }}
                                                        </button>
                                                    </div>
                                                    <audio :src="clip.previewUrl" controls class="w-full h-9"></audio>
                                                    <div x-show="clip.progress > 0 || clip.failed" class="h-1 bg-slate-800 rounded-full overflow-hidden">
                                                        <div class="h-full transition-all duration-150"
                                                             :class="clip.failed ? 'bg-rose-400' : 'bg-emerald-400'"
                                                             :style="'width:' + (clip.failed ? 100 : clip.progress) + '%'"></div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Multi-Tier Fallback Strip inside Studio -->
                                    <div class="pt-3 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <label class="inline-flex items-center gap-1.5 text-emerald-300 hover:text-emerald-200 font-bold cursor-pointer underline">
                                            <span>📁 {{ $en ? 'Attach audio files (max 10 clips)' : 'রেকর্ড করা অডিও আপলোড (একাধিক দেওয়া যাবে)' }}</span>
                                            <input type="file" accept="audio/*" multiple @change="handleAudioFile($event)" class="sr-only">
                                        </label>
                                        <a href="{{ $waFallbackUrl }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center gap-1.5 text-amber-300 hover:text-amber-200 font-bold underline">
                                            <span>💬 {{ $en ? 'Direct WhatsApp Desk' : 'সরাসরি হোয়াটসঅ্যাপে পাঠান' }} &rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- TEXT TAB -->
                            <div x-show="inputMode === 'text'" x-cloak>
                                <textarea id="text_note" x-model="textNote" rows="5"
                                          placeholder="{{ $en ? 'Area, Block/Road, Plot Katha or Flat Sq.ft, Asking Price, Papers...' : 'এলাকা ও রোড, জমি/ফ্ল্যাটের সাইজ, প্রত্যাশিত মূল্য এবং কাগজপত্রের অবস্থা লিখুন...' }}"
                                          class="w-full px-4 py-3.5 rounded-2xl bg-white border border-slate-300 text-slate-900 text-sm font-semibold focus:outline-none focus:border-emerald-600 transition leading-relaxed"></textarea>
                            </div>

                            <p x-show="errors.voice" x-text="errors.voice" class="mt-1.5 text-xs font-bold text-rose-700"></p>
                        </div>

                        <!-- 5. Compact Drag & Drop Photos, Deeds & Videos -->
                        <div class="space-y-2.5">
                            <label class="block text-sm font-bold text-slate-800">
                                {{ $en ? 'Property Photos, Deed Copies or Videos (Optional)' : 'প্রপার্টির ছবি, দলিলের কপি বা ভিডিও (ঐচ্ছিক)' }}
                            </label>

                            <label @dragover.prevent="dragActive = true"
                                   @dragleave.prevent="dragActive = false"
                                   @drop.prevent="handleDrop($event)"
                                   :class="dragActive ? 'border-emerald-600 bg-emerald-50/70' : 'border-slate-300 bg-white hover:border-emerald-500'"
                                   class="flex items-center gap-4 border-2 border-dashed rounded-2xl px-5 py-4 text-left cursor-pointer transition">
                                <input type="file" multiple accept="image/*,video/*,.pdf" @change="handleMediaFiles($event)" class="sr-only">
                                <div class="w-11 h-11 rounded-xl bg-stone-100 border border-stone-200 flex items-center justify-center text-xl shrink-0">📸</div>
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-800">
                                        {{ $en ? 'Tap to browse or drag & drop files' : 'ছবি, দলিল বা ভিডিও যুক্ত করুন (টেনে আনুন বা ট্যাপ করুন)' }}
                                    </div>
                                    <div class="text-xs font-medium text-slate-500 mt-0.5">
                                        {{ $en ? 'Max 12 photos/PDFs (15MB each) & 2 videos (120MB each)' : 'সর্বোচ্চ ১২টি ছবি/PDF (১৫ MB) এবং ২টি ভিডিও (১২০ MB)' }}
                                    </div>
                                </div>
                            </label>

                            <p x-show="mediaNotice" x-text="mediaNotice" class="text-xs font-bold text-amber-800 bg-amber-100 px-3 py-1.5 rounded-lg"></p>

                            <!-- Media Preview Grid -->
                            <div x-show="mediaItems.length > 0" x-cloak class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 pt-2">
                                <template x-for="(item, idx) in mediaItems" :key="item.id">
                                    <div class="relative rounded-xl overflow-hidden bg-slate-900 aspect-square border border-slate-300 group">
                                        <template x-if="item.kind === 'photo' && item.isImage">
                                            <img :src="item.preview" alt="" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="item.kind === 'photo' && !item.isImage">
                                            <div class="w-full h-full flex flex-col items-center justify-center p-2 text-center text-white text-[11px] font-bold">
                                                <span class="text-xl">📄</span>
                                                <span class="truncate w-full mt-1" x-text="item.file.name"></span>
                                            </div>
                                        </template>
                                        <template x-if="item.kind === 'video'">
                                            <video :src="item.preview + '#t=0.5'" muted playsinline preload="metadata" class="w-full h-full object-cover"></video>
                                        </template>

                                        <button type="button" @click="removeMedia(idx)" :disabled="submitting"
                                                class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-slate-950/80 text-white text-xs font-bold flex items-center justify-center hover:bg-rose-600 transition cursor-pointer"
                                                title="Remove">
                                            &times;
                                        </button>

                                        <!-- Upload Progress Bar -->
                                        <div x-show="item.progress > 0 || item.failed" class="absolute bottom-0 inset-x-0 h-1.5 bg-slate-800">
                                            <div class="h-full transition-all duration-150"
                                                 :class="item.failed ? 'bg-slate-400' : 'bg-emerald-400'"
                                                 :style="'width:' + (item.failed ? 100 : item.progress) + '%'"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- 6. Consent Checkbox -->
                        <div :class="errors.agree ? 'pk-field-bad' : ''" class="p-3.5 rounded-2xl bg-white border border-slate-200">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" x-model="agree"
                                       class="mt-1 w-4 h-4 rounded border-slate-400 text-emerald-700 focus:ring-emerald-600 shrink-0">
                                <span class="text-xs sm:text-sm font-medium text-slate-700 leading-relaxed">
                                    {{ $en
                                        ? 'I authorize PropertyKoi Desk to prepare my verified listing profile and contact me via WhatsApp. My phone number and documents stay strictly private.'
                                        : 'আমি প্রপার্টি কই টিমকে আমার প্রপার্টি প্রোফাইল প্রস্তুত করা ও হোয়াটসঅ্যাপে যোগাযোগ করার অনুমতি দিচ্ছি। আমার মোবাইল নম্বর ও দলিলের ছবি সম্পূর্ণ গোপন থাকবে।' }}
                                </span>
                            </label>
                            <p x-show="errors.agree" x-text="errors.agree" class="mt-1.5 text-xs font-bold text-rose-700"></p>
                        </div>

                        <!-- Live Status Region -->
                        <div role="status" aria-live="polite" x-show="statusMessage" x-cloak
                             class="p-3.5 rounded-2xl text-xs sm:text-sm font-bold"
                             :class="statusIsError ? 'bg-rose-100 text-rose-900 border border-rose-300' : 'bg-emerald-100 text-emerald-900 border border-emerald-300'"
                             x-text="statusMessage">
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" :disabled="submitting"
                                class="w-full py-4 px-6 rounded-full bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white font-black text-base shadow-xl shadow-emerald-900/15 transition flex items-center justify-center gap-2 cursor-pointer">
                            <span x-show="!submitting">{{ $en ? 'Submit Property Information' : 'প্রপার্টি তথ্য জমা দিন' }}</span>
                            <span x-show="submitting" x-cloak>⏳ {{ $en ? 'Uploading securely...' : 'সুরক্ষিতভাবে পাঠানো হচ্ছে...' }}</span>
                        </button>
                    </form>
                </div>

                <!-- RIGHT: STICKY CHECKLIST GUIDE (5 cols on lg, Image-1 inspired airy layout) -->
                <aside id="voice-guide" class="lg:col-span-5 lg:sticky lg:top-24">
                    <div class="bg-[#faf7f0] rounded-3xl p-6 sm:p-8 border border-stone-200/90 shadow-xs">
                        <div class="mb-6">
                            <span class="text-xs font-bold text-stone-500 tracking-wide block">
                                {{ $en ? 'What to share in voice or text' : 'ভয়েসে বা লিখে কী কী জানাবেন' }}
                            </span>
                            <h3 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1.5 leading-snug">
                                @if($en)
                                    Just these details <span class="text-emerald-700">will do.</span>
                                @else
                                    এগুলো বললেই <span class="text-emerald-700">চলবে।</span>
                                @endif
                            </h3>
                        </div>

                        <ol class="pk-guide-list divide-y divide-stone-200/80">
                            <li class="py-4 first:pt-1 last:pb-1">
                                <div class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">
                                    {{ $en ? 'Type & Location' : 'কী আর কোথায়' }}
                                </div>
                                <p class="text-sm font-medium text-slate-600 leading-relaxed m-0">
                                    {{ $en ? 'Land, flat, or house. Neighborhood, block, road name, and front road width.' : 'জমি, ফ্ল্যাট নাকি বাড়ি। এলাকা, ব্লক বা রোডের নাম এবং সামনের রাস্তা কত ফিট।' }}
                                </p>
                            </li>
                            <li class="py-4 first:pt-1 last:pb-1">
                                <div class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">
                                    {{ $en ? 'Size & Layout' : 'আয়তন ও সাইজ' }}
                                </div>
                                <p class="text-sm font-medium text-slate-600 leading-relaxed m-0">
                                    {{ $en ? 'Katha or decimal for land; sq.ft, bedrooms, and floor level for flats.' : 'জমি হলে কত কাঠা বা শতাংশ। ফ্ল্যাট হলে কত স্কয়ার ফিট, কয় বেড ও কত তলায়।' }}
                                </p>
                            </li>
                            <li class="py-4 first:pt-1 last:pb-1">
                                <div class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">
                                    {{ $en ? 'Asking Price' : 'প্রত্যাশিত দাম' }}
                                </div>
                                <p class="text-sm font-medium text-slate-600 leading-relaxed m-0">
                                    {{ $en ? 'Roughly what you expect—or simply mention "negotiable" if undecided.' : 'মোটামুটি কত চাইছেন। ঠিক না করে থাকলে বলুন "আলোচনা সাপেক্ষে"। ' }}
                                </p>
                            </li>
                            <li class="py-4 first:pt-1 last:pb-1">
                                <div class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">
                                    {{ $en ? 'Papers & Approvals' : 'কাগজপত্র' }}
                                </div>
                                <p class="text-sm font-medium text-slate-600 leading-relaxed m-0">
                                    {{ $en ? 'Deed, Mutation, Khajna, or RAJUK plan—whichever is ready or pending.' : 'দলিল, নামজারি, খাজনা, ফ্ল্যাট হলে রাজউক অনুমোদন—কোনটা আছে, কোনটা বাকি।' }}
                                </p>
                            </li>
                            <li class="py-4 first:pt-1 last:pb-1">
                                <div class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">
                                    {{ $en ? 'Ownership' : 'মালিকানা' }}
                                </div>
                                <p class="text-sm font-medium text-slate-600 leading-relaxed m-0">
                                    {{ $en ? 'Sole owner, joint family property, or authorized representative.' : 'আপনি একা মালিক, নাকি পরিবারের কয়েকজন মিলে বা অনুমোদিত প্রতিনিধি।' }}
                                </p>
                            </li>
                            <li class="py-4 first:pt-1 last:pb-1">
                                <div class="text-base sm:text-lg font-extrabold text-slate-900 mb-1">
                                    {{ $en ? 'Highlights & Timeline' : 'বিশেষ সুবিধা ও সময়' }}
                                </div>
                                <p class="text-sm font-medium text-slate-600 leading-relaxed m-0">
                                    {{ $en ? 'Corner plot, south facing, gas/lift, rental income, or how urgently you want to sell.' : 'কর্নার/দক্ষিণমুখী, গ্যাস/লিফট, ভাড়া আয় কিংবা কত দ্রুত বিক্রি করতে চান।' }}
                                </p>
                            </li>
                        </ol>
                    </div>
                </aside>

            </div>
        </div>
    </section>

    <!-- 3. 3-STEP PROCESS + PROPERTYKOI BETTER USP -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-10">
        <div class="max-w-2xl mb-10">
            <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-400">
                {{ $en ? 'Transparent 3-Step Workflow' : 'সহজ ৩ ধাপের প্রক্রিয়া' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black text-white mt-2">
                {{ $en ? 'How PropertyKoi Connects Owners to Serious Buyers' : 'তথ্য জমা দেওয়ার পর যেভাবে কাজ সম্পন্ন হয়' }}
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-slate-900/90 border border-white/15 rounded-3xl p-6 space-y-3">
                <div class="w-10 h-10 rounded-full bg-white/15 text-white font-black flex items-center justify-center">১</div>
                <h3 class="text-lg sm:text-xl font-black text-white">{{ $en ? 'Share Voice or Notes' : 'তথ্য ও ছবি শেয়ার করুন' }}</h3>
                <p class="text-sm sm:text-base font-medium text-slate-100 leading-relaxed">
                    {{ $en
                        ? 'Record a brief audio summary or type key details, and attach property or deed images if ready.'
                        : 'সহজ অডিও রেকর্ডিং অথবা সংক্ষিপ্ত লিখিত নোটের মাধ্যমে প্রপার্টির তথ্য ও প্রাসঙ্গিক ছবি জমা দিন।' }}
                </p>
            </div>
            <div class="bg-emerald-950/75 border border-emerald-500/50 rounded-3xl p-6 space-y-3">
                <div class="w-10 h-10 rounded-full bg-emerald-400 text-slate-950 font-black flex items-center justify-center">২</div>
                <h3 class="text-lg sm:text-xl font-black text-emerald-300">{{ $en ? 'Verified Profile & Buyer Match' : 'ভেরিফাইড লিস্টিং ও বায়ার ম্যাচিং' }}</h3>
                <p class="text-sm sm:text-base font-semibold text-white leading-relaxed">
                    {{ $en
                        ? 'PropertyKoi Desk organizes a bilingual verified listing and matches it immediately against our Buyer Demand network.'
                        : 'প্রপার্টি কই ডেস্ক আপনার প্রদত্ত তথ্য দিয়ে বাংলা ও ইংরেজি ভেরিফায়েড প্রোফাইল তৈরি করে সক্রিয় বায়ার চাহিদার সাথে ম্যাচ করে।' }}
                </p>
            </div>
            <div class="bg-slate-900/90 border border-white/15 rounded-3xl p-6 space-y-3">
                <div class="w-10 h-10 rounded-full bg-white/15 text-white font-black flex items-center justify-center">৩</div>
                <h3 class="text-lg sm:text-xl font-black text-white">{{ $en ? 'Qualified Buyer Introductions' : 'যাচাইকৃত ক্রেতার সরাসরি ভিজিট' }}</h3>
                <p class="text-sm sm:text-base font-medium text-slate-100 leading-relaxed">
                    {{ $en
                        ? 'Avoid random broker calls—connect smoothly via WhatsApp with pre-screened local and NRB buyers.'
                        : 'অপ্রাসঙ্গিক কলের ঝামেলা ছাড়াই কেবল বাজেট-যাচাইকৃত দেশি ও প্রবাসী ক্রেতাদের সাথে সরাসরি সাইট ভিজিট ও ডিলের ব্যবস্থা করা হয়।' }}
                </p>
            </div>
        </div>

        <!-- PropertyKoi USP: Sample Structured Profile Preview -->
        <div class="mt-8 bg-[#161715] text-white rounded-3xl p-6 sm:p-8 border border-white/10 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-xl">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">✨ {{ $en ? 'PropertyKoi Listing Preview' : 'আপনার তথ্য থেকে যেমন প্রোফাইল তৈরি হয়' }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-bold border border-emerald-500/30">✓ Verified Source</span>
                </div>
                <div class="text-lg sm:text-xl font-black text-white">
                    {{ $en ? '5 Katha Corner Residential Plot — Aftabnagar Block E' : 'আফতাবনগর ই-ব্লকে ৫ কাঠা কর্নার আবাসিক প্লট' }}
                </div>
                <p class="text-sm font-medium text-stone-300 m-0">
                    {{ $en
                        ? 'Matched instantly with registered active buyers in our Chahida database!'
                        : '👉 সাথে সাথে প্রপার্টি কই ডাটাবেজে থাকা সক্রিয় ক্রেতা চাহিদার (Chahida) সাথে ম্যাচিং শুরু হবে!' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-bold shrink-0">
                <span class="px-3.5 py-2 rounded-xl bg-emerald-900/70 text-emerald-200 border border-emerald-700/50">৳2.20 {{ $en ? 'Crore / Katha' : 'কোটি / কাঠা' }}</span>
                <span class="px-3.5 py-2 rounded-xl bg-white/10 text-stone-100 border border-white/10">40 ft Road</span>
                <span class="px-3.5 py-2 rounded-xl bg-white/10 text-stone-100 border border-white/10">Mutation Ready</span>
            </div>
        </div>
    </section>

    <!-- 4. SELLER PROTECTION & TRANSPARENCY MATRIX (#promise, Image-2 inspired calm & airy layout) -->
    <section id="promise" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="max-w-3xl mb-10">
            <span class="text-xs font-extrabold uppercase tracking-wider text-amber-300">
                {{ $en ? 'PropertyKoi Privacy Policy' : 'প্রপার্টি কই প্রাইভেসি পলিসি' }}
            </span>
            <h2 class="text-3xl sm:text-4xl lg:text-5xl font-black text-white mt-2 leading-tight">
                @if($en)
                    What We Do, and What We <span class="text-amber-400">Won't.</span>
                @else
                    আমরা যা করবো, আর যা <span class="text-amber-400">করবো না।</span>
                @endif
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
            <!-- DO Card -->
            <div class="bg-[#161715] border border-white/10 rounded-3xl p-7 sm:p-9 shadow-xl">
                <h3 class="text-xl sm:text-2xl font-black text-white mb-6">
                    {{ $en ? 'What We Do' : 'যা করবো' }}
                </h3>
                <ul class="divide-y divide-white/10 list-none p-0 m-0">
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-white text-slate-950 flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✓</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Build a clean bilingual (Bengali & English) verified profile from your voice or notes.' : 'আপনার কথা শুনে বাংলা ও ইংরেজি উভয় ভাষায় একটি পরিচ্ছন্ন ভেরিফায়েড প্রোফাইল তৈরি করবো।' }}</span>
                    </li>
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-white text-slate-950 flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✓</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Give honest, realistic feedback on asking price and paper readiness.' : 'কাগজপত্র আর বাজারমূল্য নিয়ে বাস্তবসম্মত ও সোজাসাপ্টা মতামত দিবো।' }}</span>
                    </li>
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-white text-slate-950 flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✓</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Match directly with pre-screened local and NRB buyers in our Chahida list.' : 'প্রপার্টি কই-এর সক্রিয় বায়ার চাহিদা তালিকার দেশি ও প্রবাসী ক্রেতাদের সাথে ম্যাচিং করবো।' }}</span>
                    </li>
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-white text-slate-950 flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✓</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Keep you updated at every step on WhatsApp while protecting your privacy.' : 'আপনার নম্বর ও দলিল গোপন রেখে প্রতিটি ধাপের আপডেট সরাসরি WhatsApp-এ জানাবো।' }}</span>
                    </li>
                </ul>
            </div>

            <!-- NEVER DO Card -->
            <div class="bg-[#1b1411] border border-rose-500/20 rounded-3xl p-7 sm:p-9 shadow-xl">
                <h3 class="text-xl sm:text-2xl font-black text-white mb-6">
                    {{ $en ? 'What We Never Do' : 'যা কখনো করবো না' }}
                </h3>
                <ul class="divide-y divide-white/10 list-none p-0 m-0">
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✕</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Never ask for upfront fees or hidden charges to list or review your property.' : 'প্রপার্টি জমা বা রিভিউ করার নামে কোনো আগাম টাকা বা গোপন চার্জ নিবো না।' }}</span>
                    </li>
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✕</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Never publish your phone number or pass deed copies to random brokers.' : 'আপনার অনুমতি ছাড়া ফোন নম্বর বা দলিলের তথ্য কোনো দালাল বা থার্ড-পার্টিকে দিবো না।' }}</span>
                    </li>
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✕</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Never make fake price promises or hide legal gaps during buyer talks.' : 'বেশি দামের মিথ্যা আশা কিংবা কাগজের ত্রুটি লুকিয়ে অস্বচ্ছ লেনদেনের চেষ্টা করবো না।' }}</span>
                    </li>
                    <li class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5">
                        <span class="w-6 h-6 rounded-full bg-rose-600 text-white flex items-center justify-center text-xs font-black shrink-0 mt-0.5">✕</span>
                        <span class="text-sm sm:text-base font-medium text-stone-200 leading-relaxed">{{ $en ? 'Never disturb you with spam calls or unsolicited marketing messages.' : 'অহেতুক ফোন কল বা বিরক্তিকর মার্কেটিং মেসেজ দিয়ে কখনোই বিরক্ত করবো না।' }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <!-- 5. FAQ ACCORDION (#faq) -->
    <section id="faq" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="text-center mb-8">
            <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-400">FAQ &bull; প্রশ্নোত্তর</span>
            <h2 class="text-2xl sm:text-3xl font-black text-white mt-1.5">
                {{ $en ? 'Common Questions from Property Owners' : 'প্রপার্টি বিক্রয় সংক্রান্ত সাধারণ প্রশ্নোত্তর' }}
            </h2>
        </div>

        @php
            $faqs = [
                [
                    'q_bn' => 'প্রপার্টি কই-তে বিক্রয়ের তথ্য জমা দিতে কি কোনো ফি দিতে হয়?',
                    'a_bn' => 'না, প্রপার্টির প্রাথমিক তথ্য, অডিও বর্ণনা ও ছবি জমা দেওয়া সম্পূর্ণ বিনামূল্যে করা যায়। সফলভাবে ক্রেতা চূড়ান্ত হয়ে ডিল সম্পন্ন হলেই কেবল স্বচ্ছ মার্কেটপ্লেস সার্ভিস শর্তাবলি প্রযোজ্য হয়।',
                    'q_en' => 'Is there any fee to submit property selling details on PropertyKoi?',
                    'a_en' => 'No. Submitting your initial property details, audio summary, and photos is 100% free. Transparent marketplace service terms apply only upon successful deal completion.',
                ],
                [
                    'q_bn' => 'আমার ব্যক্তিগত মোবাইল নম্বর ও দলিলের তথ্য কি সুরক্ষিত থাকবে?',
                    'a_bn' => 'হ্যাঁ, শতভাগ সুরক্ষিত থাকবে। আপনার হোয়াটসঅ্যাপ নম্বর, দলিলের ছবি ও অডিও ফাইল কেবল প্রপার্টি কই-এর ভেরিফিকেশন ডেস্কে সংরক্ষিত থাকে এবং পাবলিক সাইটে কখনোই প্রকাশ করা হয় না।',
                    'q_en' => 'Are my phone number and property deed files kept private?',
                    'a_en' => 'Yes, strictly confidential. Your WhatsApp number, audio files, and deed photos are stored privately for PropertyKoi Desk verification and are never displayed publicly.',
                ],
                [
                    'q_bn' => 'বাংলাদেশের কোন কোন এলাকার প্রপার্টি এখানে বিক্রয়ের জন্য দেওয়া যাবে?',
                    'a_bn' => 'ঢাকার বসুন্ধরা, আফতাবনগর, পূর্বাচল, গুলশান, বনানী, উত্তরা, মিরপুর, ধানমন্ডি, বনশ্রী ও কেরানীগঞ্জসহ বাংলাদেশের যেকোনো গুরুত্বপূর্ণ আবাসিক ও বাণিজ্যিক এলাকার প্রপার্টি জমা দেওয়া যাবে।',
                    'q_en' => 'Which locations in Bangladesh are covered for property selling?',
                    'a_en' => 'We cover prime Dhaka neighborhoods—including Bashundhara R/A, Aftabnagar, Purbachal, Gulshan, Banani, Uttara, Mirpur, Dhanmondi, Banasree, and Keraniganj—as well as key areas nationwide.',
                ],
                [
                    'q_bn' => 'প্রবাসী (NRB) মালিকরা কি বিদেশ থেকেই প্রপার্টি বিক্রয়ের আবেদন করতে পারবেন?',
                    'a_bn' => 'অবশ্যই। বিদেশে অবস্থানরত প্রবাসী মালিকরা +কান্ট্রি কোডসহ নিজের হোয়াটসঅ্যাপ নম্বর দিয়ে ইংরেজি বা বাংলায় তথ্য ও অডিও পাঠাতে পারবেন। কাগজপত্র অসম্পূর্ণ থাকলেও আমাদের টিম প্রয়োজনীয় গাইডলাইন দেবে।',
                    'q_en' => 'Can NRBs living abroad submit a property in Bangladesh for sale?',
                    'a_en' => 'Absolutely. Non-Resident Bangladeshis can submit details in English or Bengali using their international WhatsApp number (+country code), and our desk handles local buyer coordination.',
                ],
                [
                    'q_bn' => 'ব্রাউজারে মাইক্রোফোন কাজ না করলে বিকল্প কীভাবে তথ্য পাঠাবো?',
                    'a_bn' => 'রেকর্ড করতে অসুবিধা হলে ফোনে আগে রেকর্ড করা অডিও ফাইল আপলোড করতে পারেন, নিচের বক্সে সংক্ষেপে লিখে দিতে পারেন, শুধু ছবি/দলিল যুক্ত করতে পারেন অথবা সরাসরি হোয়াটসঅ্যাপ বাটনে ক্লিক করে পাঠাতে পারেন।',
                    'q_en' => 'What alternatives exist if my browser microphone does not work?',
                    'a_en' => 'You can upload an existing audio clip, type brief details into the text box, attach property/deed images, or tap the direct WhatsApp option.',
                ],
            ];
        @endphp

        <div class="space-y-3">
            @foreach($faqs as $f)
                <details class="group bg-slate-900/90 border border-white/15 rounded-2xl overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 p-5 text-sm sm:text-base font-bold text-white cursor-pointer list-none">
                        <span>{{ $en ? $f['q_en'] : $f['q_bn'] }}</span>
                        <span class="text-emerald-400 text-xl font-black transition-transform group-open:rotate-45">+</span>
                    </summary>
                    <div class="px-5 pb-5 text-sm sm:text-base font-medium text-slate-100 leading-relaxed border-t border-white/10 pt-3">
                        {{ $en ? $f['a_en'] : $f['a_bn'] }}
                    </div>
                </details>
            @endforeach
        </div>

        <div class="mt-10 text-center">
            <a href="#voice-submit"
               class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white text-slate-950 hover:bg-emerald-300 font-black text-sm transition shadow-lg">
                <span>{{ $en ? 'Back to Submission Form' : 'উপরে ফর্মে ফিরে যান' }} &uarr;</span>
            </a>
        </div>
    </section>

    <!-- Scroll-Aware Floating Bottom CTA Pill -->
    <div id="pk-voice-float"
         aria-hidden="true"
         class="fixed bottom-20 md:bottom-6 right-4 left-4 md:left-auto z-30 transition-all duration-300 translate-y-24 opacity-0 pointer-events-none">
        <a href="#voice-submit"
           class="w-full md:w-auto flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-black text-sm shadow-2xl border border-emerald-400/50 transition">
            <span>🏠</span>
            <span>{{ $en ? 'Submit Property' : 'প্রপার্টি তথ্য দিন' }} &uarr;</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function voiceSellStudio(cfg) {
        return {
            storeUrl: cfg.storeUrl,
            mediaUrl: cfg.mediaUrl,
            finishUrl: cfg.finishUrl,
            csrfToken: cfg.csrfToken,
            waDigits: cfg.waDigits,
            isEn: cfg.isEn,

            propertyType: 'land',
            inputMode: 'voice',
            sellerName: '',
            whatsappNumber: '',
            email: '',
            textNote: '',
            website: '',
            agree: false,

            recording: false,
            voiceClips: [],
            durationSec: 0,
            maxSec: 480,

            mediaRecorder: null,
            audioChunks: [],
            audioStream: null,
            audioCtx: null,
            analyser: null,
            timerInterval: null,
            waveRaf: null,
            waveBars: Array(48).fill(6),

            micError: false,
            isInAppBrowser: /FBAN|FBAV|Instagram|Line|Musical_ly/i.test(navigator.userAgent || ''),

            mediaItems: [],
            dragActive: false,
            mediaNotice: '',

            errors: {},
            submitting: false,
            statusMessage: '',
            statusIsError: false,
            submitted: false,
            refCode: '',
            firstName: '',
            failedUploads: 0,

            get hasAudio() {
                return this.voiceClips.length > 0;
            },

            formatSeconds(sec) {
                const sTotal = Math.max(0, Math.floor(sec || 0));
                const m = String(Math.floor(sTotal / 60)).padStart(2, '0');
                const s = String(sTotal % 60).padStart(2, '0');
                const raw = m + ':' + s;
                return this.isEn ? raw : this.toBn(raw);
            },

            get formattedTimer() {
                return this.formatSeconds(this.durationSec);
            },

            get formattedTotalDuration() {
                const total = this.voiceClips.reduce((sum, c) => sum + (c.durationSec || 0), 0);
                return this.formatSeconds(total);
            },

            get recorderHelpText() {
                if (this.micError) {
                    return this.micError;
                }
                if (this.recording) {
                    return this.isEn
                        ? 'Recording active... Speak freely and tap Stop when finished.'
                        : 'অডিও রেকর্ড চলছে... সহজভাবে বলুন। শেষ হলে থামান বাটনে চাপ দিন।';
                }
                if (this.voiceClips.length > 0) {
                    return this.isEn
                        ? 'Clip saved! You can record another voice clip for remaining details, or submit now.'
                        : 'ভয়েস যুক্ত হয়েছে! বাকি তথ্য আলাদাভাবে বলতে চাইলে আবার লাল বাটনে চাপ দিয়ে রেকর্ড করুন, অথবা জমা দিন।';
                }
                return this.isEn
                    ? 'Tap the red button to start recording (you can record multiple short clips).'
                    : 'লাল বাটনে চাপ দিয়ে কথা বলা শুরু করুন। চাইলে একাধিক ছোট ভয়েসেও তথ্য দিতে পারবেন।';
            },

            get confirmationWaUrl() {
                const msg = this.isEn
                    ? ('Hi PropertyKoi! My Reference Code is ' + this.refCode + '. I want to share more details.')
                    : ('আসসালামু আলাইকুম PropertyKoi! আমার রেফারেন্স কোড ' + this.refCode + '। আরও কিছু তথ্য দিতে চাই।');
                return 'https://wa.me/' + this.waDigits + '?text=' + encodeURIComponent(msg);
            },

            toBn(val) {
                return String(val).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
            },

            normalizeDigits(str) {
                const bn = '০১২৩৪৫৬৭৮৯';
                return String(str || '').replace(/[০-৯]/g, c => String(bn.indexOf(c)));
            },

            async toggleRecording() {
                if (this.recording) {
                    this.stopRecording();
                    return;
                }
                this.micError = '';
                this.errors.voice = '';

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
                    this.micError = this.isEn
                        ? 'In-browser audio recording is unavailable here. Please upload an audio file or send via WhatsApp.'
                        : 'এই ব্রাউজারে সরাসরি অডিও রেকর্ড সাপোর্ট করছে না। অনুগ্রহ করে অডিও ফাইল আপলোড করুন অথবা হোয়াটসঅ্যাপে পাঠান।';
                    return;
                }

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({
                        audio: { echoCancellation: true, noiseSuppression: true }
                    });
                    this.audioStream = stream;
                    this.audioChunks = [];
                    this.durationSec = 0;

                    const mimePriority = [
                        { mime: 'audio/webm;codecs=opus', ext: 'webm' },
                        { mime: 'audio/mp4', ext: 'm4a' },
                        { mime: 'audio/webm', ext: 'webm' },
                        { mime: 'audio/ogg;codecs=opus', ext: 'ogg' },
                    ];
                    let chosen = null;
                    for (const c of mimePriority) {
                        if (MediaRecorder.isTypeSupported(c.mime)) {
                            chosen = c;
                            break;
                        }
                    }

                    const opts = chosen ? { mimeType: chosen.mime, audioBitsPerSecond: 64000 } : { audioBitsPerSecond: 64000 };
                    const clipExt = chosen ? chosen.ext : 'webm';
                    this.mediaRecorder = new MediaRecorder(stream, opts);

                    this.mediaRecorder.ondataavailable = (e) => {
                        if (e.data && e.data.size > 0) this.audioChunks.push(e.data);
                    };

                    this.mediaRecorder.onstop = () => {
                        const type = chosen ? chosen.mime : 'audio/webm';
                        const blob = new Blob(this.audioChunks, { type });
                        const recordedSec = Math.max(1, this.durationSec);
                        if (this.voiceClips.length < 10) {
                            this.voiceClips.push({
                                id: Math.random().toString(36).slice(2),
                                blob,
                                ext: clipExt,
                                previewUrl: URL.createObjectURL(blob),
                                durationSec: recordedSec,
                                label: this.isEn ? 'Mic Recording' : 'মাইক্রোফোন রেকর্ড',
                                progress: 0,
                                failed: false,
                            });
                        }
                        this.durationSec = 0;
                        this.cleanupAudioHardware();
                    };

                    this.setupVisualizer(stream);
                    this.mediaRecorder.start(1000);
                    this.recording = true;

                    const startedAt = Date.now();
                    this.timerInterval = setInterval(() => {
                        this.durationSec = Math.floor((Date.now() - startedAt) / 1000);
                        if (this.durationSec >= this.maxSec) {
                            this.stopRecording();
                        }
                    }, 250);
                } catch (err) {
                    this.micError = this.isEn
                        ? 'Microphone permission was denied. Please allow mic access or use audio upload / WhatsApp below.'
                        : 'মাইক্রোফোনের অনুমতি পাওয়া যায়নি। ব্রাউজারে Mic Allow করুন অথবা নিচে অডিও আপলোড / WhatsApp ব্যবহার করুন।';
                    this.cleanupAudioHardware();
                }
            },

            stopRecording() {
                this.recording = false;
                if (this.timerInterval) {
                    clearInterval(this.timerInterval);
                    this.timerInterval = null;
                }
                if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                    this.mediaRecorder.stop();
                }
            },

            setupVisualizer(stream) {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    this.audioCtx = new Ctx();
                    const src = this.audioCtx.createMediaStreamSource(stream);
                    this.analyser = this.audioCtx.createAnalyser();
                    this.analyser.fftSize = 512;
                    src.connect(this.analyser);

                    const data = new Uint8Array(this.analyser.fftSize);
                    const draw = () => {
                        if (!this.recording || !this.analyser) return;
                        this.analyser.getByteTimeDomainData(data);
                        let peak = 0;
                        for (let i = 0; i < data.length; i++) {
                            const diff = Math.abs(data[i] - 128);
                            if (diff > peak) peak = diff;
                        }
                        const nextHeight = Math.max(4, Math.min(54, Math.round(peak * 1.15)));
                        const nextBars = this.waveBars.slice(1);
                        nextBars.push(nextHeight);
                        this.waveBars = nextBars;

                        this.waveRaf = setTimeout(() => requestAnimationFrame(draw), 70);
                    };
                    draw();
                } catch (e) {}
            },

            cleanupAudioHardware() {
                if (this.waveRaf) {
                    clearTimeout(this.waveRaf);
                    this.waveRaf = null;
                }
                if (this.audioStream) {
                    this.audioStream.getTracks().forEach(t => t.stop());
                    this.audioStream = null;
                }
                if (this.audioCtx && this.audioCtx.state !== 'closed') {
                    this.audioCtx.close().catch(() => {});
                    this.audioCtx = null;
                }
                this.analyser = null;
                this.waveBars = Array(48).fill(6);
            },

            clearAudio() {
                this.voiceClips.forEach(c => c.previewUrl && URL.revokeObjectURL(c.previewUrl));
                this.voiceClips = [];
                this.durationSec = 0;
            },

            removeVoiceClip(idx) {
                const clip = this.voiceClips[idx];
                if (clip && clip.previewUrl) URL.revokeObjectURL(clip.previewUrl);
                this.voiceClips.splice(idx, 1);
            },

            handleAudioFile(e) {
                const files = e.target.files ? Array.from(e.target.files) : [];
                if (files.length === 0) return;

                this.micError = '';
                this.errors.voice = '';

                for (const file of files) {
                    if (this.voiceClips.length >= 10) {
                        this.micError = this.isEn ? 'Maximum 10 voice clips allowed.' : 'সর্বোচ্চ ১০টি ভয়েস ক্লিপ যুক্ত করা যাবে।';
                        break;
                    }
                    if (file.size > 40 * 1024 * 1024) {
                        this.micError = this.isEn ? 'Audio file too large (max 40MB).' : 'একটি অডিও ফাইল ৪০ MB এর বেশি, সেটি বাদ দেওয়া হয়েছে।';
                        continue;
                    }
                    const ext = (file.name.split('.').pop() || 'mp3').toLowerCase();
                    const previewUrl = URL.createObjectURL(file);
                    const clip = {
                        id: Math.random().toString(36).slice(2),
                        blob: file,
                        ext,
                        previewUrl,
                        durationSec: 0,
                        label: file.name,
                        progress: 0,
                        failed: false,
                    };
                    this.voiceClips.push(clip);

                    // Read duration asynchronously from audio metadata
                    const probe = new Audio(previewUrl);
                    probe.addEventListener('loadedmetadata', () => {
                        if (isFinite(probe.duration) && probe.duration > 0) {
                            clip.durationSec = Math.round(probe.duration);
                        }
                    });
                }
                e.target.value = '';
            },

            handleDrop(e) {
                this.dragActive = false;
                if (e.dataTransfer && e.dataTransfer.files) {
                    this.addFiles(Array.from(e.dataTransfer.files));
                }
            },

            handleMediaFiles(e) {
                if (e.target.files) {
                    this.addFiles(Array.from(e.target.files));
                    e.target.value = '';
                }
            },

            addFiles(files) {
                this.mediaNotice = '';
                this.errors.voice = '';
                for (const file of files) {
                    const isVideo = file.type.startsWith('video/');
                    const kind = isVideo ? 'video' : 'photo';
                    const isImage = file.type.startsWith('image/');

                    const photoCount = this.mediaItems.filter(m => m.kind === 'photo').length;
                    const videoCount = this.mediaItems.filter(m => m.kind === 'video').length;

                    if (kind === 'photo' && photoCount >= 12) {
                        this.mediaNotice = this.isEn ? 'Maximum 12 photos allowed.' : 'ছবি সর্বোচ্চ ১২টা।';
                        continue;
                    }
                    if (kind === 'video' && videoCount >= 2) {
                        this.mediaNotice = this.isEn ? 'Maximum 2 videos allowed.' : 'ভিডিও সর্বোচ্চ ২টা।';
                        continue;
                    }
                    const limitMb = kind === 'video' ? 120 : 15;
                    if (file.size > limitMb * 1024 * 1024) {
                        this.mediaNotice = this.isEn
                            ? (`File "${file.name}" exceeds ${limitMb}MB limit.`)
                            : (`একটা ফাইল ${this.toBn(limitMb)} MB এর বেশি, ওটা বাদ দিলাম।`);
                        continue;
                    }

                    this.mediaItems.push({
                        id: Math.random().toString(36).slice(2),
                        file,
                        kind,
                        isImage,
                        preview: URL.createObjectURL(file),
                        progress: 0,
                        failed: false,
                    });
                }
            },

            removeMedia(idx) {
                const item = this.mediaItems[idx];
                if (item && item.preview) URL.revokeObjectURL(item.preview);
                this.mediaItems.splice(idx, 1);
            },

            validate() {
                this.errors = {};
                const name = this.sellerName.trim();
                if (name.length < 2) {
                    this.errors.name = this.isEn ? 'Please enter your name.' : 'অনুগ্রহ করে আপনার নাম লিখুন।';
                }

                const normPhone = this.normalizeDigits(this.whatsappNumber).trim();
                const isIntl = normPhone.startsWith('+') && !normPhone.startsWith('+880');
                const digitsOnly = normPhone.replace(/\D/g, '').replace(/^(00)?880/, '').replace(/^0+/, '');
                const validPhone = isIntl
                    ? (normPhone.replace(/\D/g, '').length >= 8 && normPhone.replace(/\D/g, '').length <= 15)
                    : /^1[3-9]\d{8}$/.test(digitsOnly);

                if (!validPhone) {
                    this.errors.whatsapp = this.isEn
                        ? 'Please enter a valid WhatsApp number (e.g. 1711XXXXXX).'
                        : 'সঠিক হোয়াটসঅ্যাপ নম্বর দিন (যেমন: 1711XXXXXX)।';
                }

                if (!this.hasAudio && this.textNote.trim().length < 10 && this.mediaItems.length === 0) {
                    this.errors.voice = this.isEn
                        ? 'Please record a brief audio, write details, or attach photos.'
                        : 'অনুগ্রহ করে প্রপার্টির অডিও রেকর্ড দিন, নিচে সংক্ষেপে লিখুন অথবা ছবি যুক্ত করুন।';
                }

                if (!this.agree) {
                    this.errors.agree = this.isEn ? 'Please accept the privacy consent to proceed.' : 'তথ্য জমা দেওয়ার আগে সম্মতি বক্সে টিক দিন।';
                }

                return Object.keys(this.errors).length === 0;
            },

            async submitAll() {
                if (this.recording) this.stopRecording();
                if (!this.validate()) {
                    const firstErr = document.querySelector('.pk-field-bad');
                    if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                this.submitting = true;
                this.statusIsError = false;
                this.statusMessage = this.isEn
                    ? 'Submitting securely... large voice notes may take a few seconds.'
                    : 'পাঠানো হচ্ছে... ভয়েস বড় হলে একটু সময় লাগতে পারে।';

                try {
                    const primaryClip = this.voiceClips.length > 0 ? this.voiceClips[0] : null;
                    const extraClips = this.voiceClips.length > 1 ? this.voiceClips.slice(1) : [];
                    const totalPhase2 = extraClips.length + this.mediaItems.length;

                    const fd = new FormData();
                    fd.append('_token', this.csrfToken);
                    fd.append('seller_name', this.sellerName.trim());
                    fd.append('whatsapp_number', this.normalizeDigits(this.whatsappNumber).trim());
                    fd.append('email', this.email.trim());
                    fd.append('property_type', this.propertyType);
                    fd.append('text_note', this.textNote.trim());
                    fd.append('secs', String(primaryClip ? (primaryClip.durationSec || 0) : 0));
                    fd.append('media_count', String(totalPhase2));
                    fd.append('agree', this.agree ? '1' : '0');
                    fd.append('website', this.website);
                    if (primaryClip) {
                        fd.append('audio', primaryClip.blob, 'voice.' + primaryClip.ext);
                    }

                    const res = await fetch(this.storeUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                        body: fd,
                    });
                    const data = await res.json();

                    if (!res.ok || !data.ok) {
                        this.statusIsError = true;
                        this.statusMessage = data.message || (this.isEn ? 'Failed to submit. Please try again.' : 'পাঠানো যায়নি। আবার চেষ্টা করুন।');
                        this.submitting = false;
                        return;
                    }

                    this.refCode = data.ref;
                    const token = data.t;
                    this.firstName = this.sellerName.trim().split(/\s+/)[0].replace(/[<>&"]/g, '');
                    this.failedUploads = 0;

                    // Phase 2: Sequential extra voice clips + photo/video uploads with progress bars
                    if (totalPhase2 > 0 && token !== 'noop') {
                        for (let cIdx = 0; cIdx < extraClips.length; cIdx++) {
                            const clip = extraClips[cIdx];
                            this.statusMessage = (this.isEn ? 'Uploading voice clip ' : 'অতিরিক্ত ভয়েস যাচ্ছে ')
                                + (this.isEn ? (cIdx + 2) : this.toBn(cIdx + 2)) + '/' + (this.isEn ? this.voiceClips.length : this.toBn(this.voiceClips.length));

                            const clipItem = {
                                kind: 'audio',
                                file: new File([clip.blob], 'voice_' + (cIdx + 2) + '.' + clip.ext, { type: clip.blob.type || 'audio/webm' }),
                                duration: clip.durationSec || 0,
                                set progress(v) { clip.progress = v; },
                                get progress() { return clip.progress; },
                            };
                            const ok = await this.uploadSingleFile(clipItem, this.refCode, token);
                            if (!ok) {
                                clip.failed = true;
                                this.failedUploads++;
                            }
                        }

                        for (let i = 0; i < this.mediaItems.length; i++) {
                            const item = this.mediaItems[i];
                            const labelPrefix = item.kind === 'video'
                                ? (this.isEn ? 'Uploading video' : 'ভিডিও যাচ্ছে')
                                : (this.isEn ? 'Uploading photo' : 'ছবি যাচ্ছে');
                            this.statusMessage = `${labelPrefix}: ${this.isEn ? (i + 1) : this.toBn(i + 1)}/${this.isEn ? this.mediaItems.length : this.toBn(this.mediaItems.length)}`;

                            const ok = await this.uploadSingleFile(item, this.refCode, token);
                            if (!ok) {
                                item.failed = true;
                                this.failedUploads++;
                            }
                        }

                        // Phase 3: Finalize
                        const fin = new FormData();
                        fin.append('_token', this.csrfToken);
                        fin.append('ref', this.refCode);
                        fin.append('t', token);
                        await fetch(this.finishUrl, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                            body: fin,
                        }).catch(() => null);
                    }

                    this.submitted = true;
                    this.submitting = false;
                    this.statusMessage = '';
                    document.getElementById('voice-submit')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } catch (err) {
                    this.statusIsError = true;
                    this.statusMessage = this.isEn
                        ? 'Network error. Please check internet connection or send via WhatsApp.'
                        : 'পাঠানো যায়নি। নেট চেক করে আবার চেষ্টা করেন, অথবা WhatsApp-এ ভয়েস পাঠান।';
                    this.submitting = false;
                }
            },

            uploadSingleFile(item, ref, token) {
                return new Promise((resolve) => {
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', this.mediaUrl, true);
                    xhr.setRequestHeader('X-CSRF-TOKEN', this.csrfToken);
                    xhr.setRequestHeader('Accept', 'application/json');

                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) {
                            item.progress = Math.round((e.loaded / e.total) * 100);
                        }
                    };
                    xhr.onload = () => {
                        if (xhr.status >= 200 && xhr.status < 300) {
                            item.progress = 100;
                            resolve(true);
                        } else {
                            resolve(false);
                        }
                    };
                    xhr.onerror = () => resolve(false);

                    const fd = new FormData();
                    fd.append('_token', this.csrfToken);
                    fd.append('ref', ref);
                    fd.append('t', token);
                    fd.append('kind', item.kind);
                    if (item.kind === 'audio' && item.duration) {
                        fd.append('duration', String(item.duration));
                    }
                    fd.append('file', item.file);
                    xhr.send(fd);
                });
            },

            resetForm() {
                this.submitted = false;
                this.clearAudio();
                this.mediaItems.forEach(m => m.preview && URL.revokeObjectURL(m.preview));
                this.mediaItems = [];
                this.textNote = '';
                this.statusMessage = '';
                this.failedUploads = 0;
            }
        };
    }

    // Floating scroll CTA visibility
    (function() {
        const sec = document.getElementById('voice-submit');
        const pill = document.getElementById('pk-voice-float');
        if (!sec || !pill) return;

        const toggle = () => {
            const rect = sec.getBoundingClientRect();
            const past = rect.bottom < 80;
            if (past) {
                pill.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
                pill.setAttribute('aria-hidden', 'false');
            } else {
                pill.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');
                pill.setAttribute('aria-hidden', 'true');
            }
        };
        window.addEventListener('scroll', toggle, { passive: true });
        toggle();
    })();
</script>
@endpush

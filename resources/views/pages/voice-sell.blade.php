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
        padding-left: 2.35rem;
    }
    .pk-guide-list li::before {
        content: counter(gcount, {{ $en ? 'decimal' : 'bengali' }});
        position: absolute;
        left: 0;
        top: 0.1rem;
        width: 1.65rem;
        height: 1.65rem;
        border-radius: 9999px;
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
        font-weight: 800;
        font-size: 0.78rem;
        display: flex;
        align-items: center;
        justify-content: center;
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
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-bold text-emerald-300 mb-5">
                <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                <span>{{ $en ? 'Land · Flat · House · Commercial · Land Share' : 'জমি · ফ্ল্যাট · বাড়ি · কমার্শিয়াল স্পেস' }}</span>
            </div>

            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight text-white leading-[1.12] m-0">
                @if($en)
                    Selling your property? <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-300 via-teal-200 to-amber-300">Just say it in voice</span>, we organize the rest.
                @else
                    প্রপার্টি বিক্রি করবেন? <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-300 via-teal-200 to-amber-300">ভয়েসে বলেন</span>, বাকিটা আমরা গুছাই।
                @endif
            </h1>

            <p class="mt-4 sm:mt-5 text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
                @if($en)
                    No tedious 25-field listing form. Leave your name, WhatsApp number, and a 2–5 minute voice note describing your property. PropertyKoi Desk builds your verified listing and instantly matches active buyers.
                @else
                    ২৫টা কঠিন ঘরের ফর্ম পূরণ করার ঝামেলা নাই। শুধু আপনার নাম, WhatsApp নাম্বার আর ২–৫ মিনিটের ভয়েসে প্রপার্টির কথা বলেন। প্রপার্টি কই টিম ভেরিফায়েড প্রোফাইল বানিয়ে সরাসরি ক্রেতা চাহিদার সাথে ম্যাচ করে দিবে।
                @endif
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <a href="#voice-submit"
                   class="px-6 py-3.5 rounded-full bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-sm shadow-lg shadow-emerald-500/25 transition inline-flex items-center gap-2">
                    <span>🎙️</span>
                    <span>{{ $en ? 'Record or Submit Now' : 'এখনই জমা দিন' }} &darr;</span>
                </a>
                <a href="#promise"
                   class="px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/15 text-white font-bold text-sm border border-white/20 transition inline-flex items-center gap-2">
                    <span>{{ $en ? 'Read Our Guarantee First' : 'আগে শর্তগুলো দেখি' }}</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. MAIN CONVERSION CARD + STICKY 7-STEP GUIDE (#voice-submit) -->
    <section id="voice-submit" class="relative z-10 px-3 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <div class="pk-paper-card p-5 sm:p-8 lg:p-12 shadow-2xl border border-stone-200/80">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

                <!-- LEFT: FRICTIONLESS VOICE FORM (7 cols on lg) -->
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
                            <span x-text="isEn ? ('Thank you, ' + firstName + '! Received.') : ('ধন্যবাদ, ' + firstName + '! পেয়ে গেছি।')"></span>
                        </h2>

                        <template x-if="failedUploads > 0">
                            <p class="text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 inline-block">
                                <span x-text="isEn ? (failedUploads + ' file(s) could not upload. Please send them on WhatsApp with your reference code.') : (toBn(failedUploads) + 'টা ফাইল আপলোড হয়নি। ওগুলো রেফারেন্স কোডসহ WhatsApp-এ পাঠিয়ে দিন।')"></span>
                            </p>
                        </template>

                        <div class="space-y-1.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-600 block">
                                {{ $en ? 'Your Reference Code' : 'আপনার রেফারেন্স কোড' }}
                            </span>
                            <div class="inline-block px-6 py-3 rounded-2xl bg-slate-900 text-emerald-300 font-mono text-2xl font-black tracking-wider shadow-md" x-text="refCode"></div>
                        </div>

                        <p class="text-sm sm:text-base text-slate-700 max-w-lg mx-auto leading-relaxed">
                            @if($en)
                                PropertyKoi Desk is reviewing your submission and matching it with registered buyer demands right now. We will reach out to you on WhatsApp shortly.
                            @else
                                প্রপার্টি কই টিম এখন আপনার <span x-text="hasAudio ? 'ভয়েস শুনে' : 'তথ্য দেখে'"></span> প্রোফাইল গোছাচ্ছে এবং আমাদের সক্রিয় বায়ার চাহিদার সাথে ম্যাচ করছে। খুব দ্রুত আপনার WhatsApp-এ নক দেওয়া হবে।
                            @endif
                        </p>

                        <div class="pt-3 flex flex-wrap items-center justify-center gap-3">
                            <a :href="confirmationWaUrl" target="_blank" rel="noopener"
                               class="px-6 py-3.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-md transition inline-flex items-center gap-2">
                                <span>💬</span>
                                <span>{{ $en ? 'Message Desk on WhatsApp' : 'কোনো কিছু যোগ করতে WhatsApp করেন' }}</span>
                            </a>
                            <button type="button" @click="resetForm()"
                                    class="px-5 py-3.5 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold text-sm transition cursor-pointer">
                                {{ $en ? 'Submit Another Property' : 'আরেকটি প্রপার্টি দিন' }}
                            </button>
                        </div>
                    </div>

                    <!-- Submission Form -->
                    <form x-show="!submitted" @submit.prevent="submitAll()" id="voice-sell-form" class="space-y-6" novalidate>
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 bg-emerald-100 px-3 py-1 rounded-full border border-emerald-200">
                                {{ $en ? 'Takes only 2–3 minutes' : 'মাত্র ২–৩ মিনিট লাগবে' }}
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mt-2.5">
                                {{ $en ? 'Tell us about your property' : 'প্রপার্টির তথ্য দিন' }}
                            </h2>
                        </div>

                        <!-- Honeypot (Screen-reader & keyboard safe) -->
                        <div class="pk-hp" aria-hidden="true">
                            <label for="pk-website">Website</label>
                            <input type="text" id="pk-website" name="website" x-model="website" tabindex="-1" autocomplete="off">
                        </div>

                        <!-- 1. Optional Property Type Chips (All have explicit values!) -->
                        <fieldset class="space-y-2.5">
                            <legend class="text-sm font-bold text-slate-800">
                                {{ $en ? 'What are you selling? (Optional)' : 'কী বিক্রি করবেন? (না বুঝলে বাদ দেন)' }}
                            </legend>
                            <div class="flex flex-wrap gap-2">
                                @php
                                    $types = [
                                        ['val' => 'land',       'bn' => 'জমি / প্লট',       'en' => 'Land / Plot'],
                                        ['val' => 'flat',       'bn' => 'ফ্ল্যাট',          'en' => 'Flat / Apartment'],
                                        ['val' => 'building',   'bn' => 'বাড়ি / ভবন',       'en' => 'House / Building'],
                                        ['val' => 'commercial', 'bn' => 'কমার্শিয়াল',       'en' => 'Commercial'],
                                        ['val' => 'other',      'bn' => 'অন্য কিছু',        'en' => 'Other'],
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
                                    {{ $en ? 'Your Name *' : 'আপনার নাম *' }}
                                </label>
                                <input id="seller_name" type="text" x-model="sellerName"
                                       placeholder="{{ $en ? 'e.g. Rafiqul Islam' : 'যেমন: রফিকুল ইসলাম' }}"
                                       class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-300 text-slate-900 text-sm font-medium focus:outline-none focus:border-emerald-600 transition">
                                <p x-show="errors.name" x-text="errors.name" class="mt-1 text-xs font-bold text-rose-700"></p>
                            </div>

                            <div :class="errors.whatsapp ? 'pk-field-bad' : ''">
                                <label for="whatsapp_number" class="block text-sm font-bold text-slate-800 mb-1.5">
                                    {{ $en ? 'WhatsApp Number *' : 'WhatsApp নাম্বার *' }}
                                </label>
                                <div class="flex rounded-2xl overflow-hidden border border-slate-300 bg-white focus-within:border-emerald-600 transition">
                                    <span class="px-3.5 py-3 bg-slate-100 text-slate-700 font-bold text-sm border-r border-slate-300 select-none flex items-center">
                                        +880
                                    </span>
                                    <input id="whatsapp_number" type="tel" x-model="whatsappNumber"
                                           placeholder="1711XXXXXX"
                                           class="w-full px-3.5 py-3 text-slate-900 text-sm font-medium focus:outline-none bg-transparent">
                                </div>
                                <p class="mt-1 text-xs text-slate-600">
                                    {{ $en ? 'Bengali digits (০-৯) or international +number supported.' : 'বাংলা সংখ্যা বা সামনে 0 দিলেও সমস্যা নেই; প্রবাসী হলে +সহ লিখেন।' }}
                                </p>
                                <p x-show="errors.whatsapp" x-text="errors.whatsapp" class="mt-1 text-xs font-bold text-rose-700"></p>
                            </div>
                        </div>

                        <!-- Optional Email -->
                        <div>
                            <label for="seller_email" class="block text-sm font-bold text-slate-800 mb-1.5">
                                {{ $en ? 'Email (Optional)' : 'ইমেইল (না দিলেও চলবে)' }}
                            </label>
                            <input id="seller_email" type="email" x-model="email"
                                   placeholder="you@example.com"
                                   class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-300 text-slate-900 text-sm font-medium focus:outline-none focus:border-emerald-600 transition">
                            <p x-show="errors.email" x-text="errors.email" class="mt-1 text-xs font-bold text-rose-700"></p>
                        </div>

                        <!-- 3. IN-BROWSER LIVE VOICE RECORDING STUDIO -->
                        <div :class="errors.voice ? 'pk-field-bad' : ''">
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-sm font-bold text-slate-900 flex items-center gap-1.5">
                                    <span>🎙️</span>
                                    <span>{{ $en ? 'Describe your property by voice' : 'ভয়েসে প্রপার্টির বিবরণ বলুন' }}</span>
                                </label>
                                <a href="#voice-guide" class="lg:hidden text-xs font-bold text-emerald-700 underline">
                                    {{ $en ? 'What to say? See list' : 'কী বলবেন? লিস্ট দেখুন' }} &darr;
                                </a>
                            </div>

                            <!-- In-App Browser Notice if FB/IG/Messenger WebView detected -->
                            <div x-show="isInAppBrowser" x-cloak class="mb-3 p-3 rounded-xl bg-amber-100 border border-amber-300 text-xs text-amber-950 font-semibold leading-relaxed">
                                {{ $en
                                    ? 'You are browsing inside an in-app browser (Facebook/Messenger). If mic permission fails, simply upload a recorded audio file below or send via WhatsApp.'
                                    : 'আপনি ফেসবুক/মেসেঞ্জারের ভেতর থেকে ব্রাউজ করছেন। মাইক্রোফোন কাজ না করলে নিচের "অডিও ফাইল দিন" বা হোয়াটসঅ্যাপ ব্যবহার করতে পারেন।' }}
                            </div>

                            <div class="pk-recorder-box bg-slate-950 text-white rounded-3xl p-5 sm:p-6 border border-slate-800 shadow-lg space-y-4">
                                <div class="flex items-center gap-4 sm:gap-5">
                                    <!-- Morphing Record / Stop Button -->
                                    <button type="button"
                                            @click="toggleRecording()"
                                            :disabled="submitting"
                                            :aria-label="recording ? '{{ $en ? 'Stop recording' : 'রেকর্ড থামান' }}' : '{{ $en ? 'Start recording' : 'রেকর্ড শুরু করুন' }}'"
                                            class="w-16 h-16 sm:w-[74px] sm:h-[74px] rounded-full shrink-0 flex items-center justify-center transition cursor-pointer shadow-lg"
                                            :class="recording ? 'bg-rose-600 hover:bg-rose-500 pk-rec-active' : 'bg-rose-600 hover:bg-rose-500'">
                                        <span x-show="!recording" class="w-6 h-6 rounded-full bg-white shadow-inner"></span>
                                        <span x-show="recording" x-cloak class="w-5 h-5 rounded-sm bg-white"></span>
                                    </button>

                                    <div class="flex-1 min-w-0 space-y-2">
                                        <div class="flex items-center justify-between text-xs font-bold">
                                            <span class="uppercase tracking-wider" :class="recording ? 'text-rose-400' : (hasAudio ? 'text-emerald-400' : 'text-slate-300')">
                                                <span x-show="recording" x-cloak>{{ $en ? 'Recording...' : 'রেকর্ড হচ্ছে...' }}</span>
                                                <span x-show="!recording && hasAudio" x-cloak>{{ $en ? 'Voice Ready' : 'ভয়েস রেকর্ড সম্পন্ন' }}</span>
                                                <span x-show="!recording && !hasAudio">{{ $en ? 'Tap Red Button & Speak' : 'লাল বাটনে চাপ দিয়ে বলুন' }}</span>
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
                                <p class="text-xs leading-relaxed m-0" :class="micError ? 'text-rose-300 font-semibold' : 'text-slate-300'" x-text="recorderHelpText"></p>

                                <!-- Playback Review Bar -->
                                <div x-show="audioPreviewUrl" x-cloak class="pt-3 border-t border-slate-800 flex flex-col sm:flex-row items-center gap-3">
                                    <audio :src="audioPreviewUrl" controls class="w-full h-10"></audio>
                                    <button type="button" @click="clearAudio()"
                                            class="shrink-0 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold text-slate-200 transition cursor-pointer">
                                        🔄 {{ $en ? 'Re-record' : 'আবার রেকর্ড করি' }}
                                    </button>
                                </div>

                                <!-- Multi-Tier Fallback Strip inside Studio -->
                                <div class="pt-3 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <label class="inline-flex items-center gap-1.5 text-emerald-300 hover:text-emerald-200 font-bold cursor-pointer underline">
                                        <span>📁 {{ $en ? 'Upload pre-recorded audio' : 'অডিও ফাইল দিন (সর্বোচ্চ ৪০ MB)' }}</span>
                                        <input type="file" accept="audio/*" @change="handleAudioFile($event)" class="sr-only">
                                    </label>
                                    <a href="{{ $waFallbackUrl }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 text-amber-300 hover:text-amber-200 font-bold underline">
                                        <span>💬 {{ $en ? 'Or send voice on WhatsApp' : 'অথবা WhatsApp-এ ভয়েস পাঠান' }} &rarr;</span>
                                    </a>
                                </div>
                            </div>

                            <p x-show="errors.voice" x-text="errors.voice" class="mt-1.5 text-xs font-bold text-rose-700"></p>
                        </div>

                        <!-- 4. Text Note Fallback -->
                        <div>
                            <label for="text_note" class="block text-sm font-bold text-slate-800 mb-1.5">
                                {{ $en ? 'Or write brief details (optional if voice/photos attached)' : 'লিখে দিতে চাইলে (ভয়েস দিতে না পারলে এখানে লিখেন)' }}
                            </label>
                            <textarea id="text_note" x-model="textNote" rows="3"
                                      placeholder="{{ $en ? 'Location/Block, Plot/Flat size, Asking price, Document status...' : 'এলাকা, সাইজ, দাম, কাগজপত্রের অবস্থা...' }}"
                                      class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-300 text-slate-900 text-sm font-medium focus:outline-none focus:border-emerald-600 transition"></textarea>
                        </div>

                        <!-- 5. Drag & Drop Photos, Deeds & Videos -->
                        <div class="space-y-2.5">
                            <label class="block text-sm font-bold text-slate-800">
                                {{ $en ? 'Photos, Deeds (Khatian/Dalil) or Short Videos (Optional)' : 'ছবি, দলিলের ফটো বা ভিডিও (না দিলেও চলবে)' }}
                            </label>

                            <label @dragover.prevent="dragActive = true"
                                   @dragleave.prevent="dragActive = false"
                                   @drop.prevent="handleDrop($event)"
                                   :class="dragActive ? 'border-emerald-600 bg-emerald-50/70' : 'border-slate-300 bg-white hover:border-emerald-500'"
                                   class="block border-2 border-dashed rounded-2xl p-5 text-center cursor-pointer transition">
                                <input type="file" multiple accept="image/*,video/*,.pdf" @change="handleMediaFiles($event)" class="sr-only">
                                <div class="text-2xl mb-1">📸</div>
                                <div class="text-sm font-bold text-slate-800">
                                    {{ $en ? 'Click or drag & drop files here' : 'এখানে ক্লিক করুন বা ফাইল টেনে ছেড়ে দিন' }}
                                </div>
                                <div class="text-xs text-slate-600 mt-1">
                                    {{ $en ? 'Up to 12 photos (max 15MB) & 2 videos (max 120MB)' : 'সর্বোচ্চ ১২টি ছবি/দলিল (১৫ MB) ও ২টি ভিডিও (১২০ MB)' }}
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
                                <span class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                    {{ $en
                                        ? 'I consent to PropertyKoi organizing my property profile and contacting me via WhatsApp. My phone number and documents will NEVER be shared publicly without my permission.'
                                        : 'আমার দেওয়া তথ্য দিয়ে প্রপার্টি প্রোফাইল বানানো আর WhatsApp-এ যোগাযোগ করায় আমি রাজি। আমার নাম্বার ও দলিলের ছবি অনুমতি ছাড়া কারো সাথে শেয়ার হবে না।' }}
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
                            <span x-show="!submitting">🚀 {{ $en ? 'Submit Property Details' : 'জমা দিন' }}</span>
                            <span x-show="submitting" x-cloak>⏳ {{ $en ? 'Sending securely...' : 'পাঠানো হচ্ছে...' }}</span>
                        </button>
                    </form>
                </div>

                <!-- RIGHT: STICKY 7-POINT CHECKLIST GUIDE + SAMPLE PREVIEW (5 cols on lg) -->
                <aside id="voice-guide" class="lg:col-span-5 lg:sticky lg:top-24 space-y-6">
                    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-stone-200 shadow-sm space-y-5">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">
                                {{ $en ? 'Voice Guide' : 'কী কী বলবেন?' }}
                            </span>
                            <h3 class="text-xl font-black text-slate-900 mt-1">
                                {{ $en ? 'Just mention these 7 things' : 'এগুলো বললেই যথেষ্ট' }}
                            </h3>
                            <p class="text-xs text-slate-600 mt-1">
                                {{ $en ? 'Speak naturally—even 3 or 4 points are enough to start.' : 'সবগুলো জানা না থাকলে যতটুকু জানেন সেটুকুই বলেন।' }}
                            </p>
                        </div>

                        <ol class="pk-guide-list space-y-3 text-xs sm:text-sm text-slate-700 leading-relaxed">
                            <li><strong>{{ $en ? 'Location:' : 'অবস্থান ও এলাকা:' }}</strong> {{ $en ? 'Area, Block/Sector, Road width.' : 'কোন এলাকা, ব্লক/সেক্টর এবং সামনের রাস্তা কত ফিট চওড়া।' }}</li>
                            <li><strong>{{ $en ? 'Size & Type:' : 'সাইজ ও ধরন:' }}</strong> {{ $en ? 'Katha/Decimal (land) or Sq.ft/Bedrooms (flat).' : 'কত কাঠা/শতাংশ জমি বা কত স্কয়ার ফিট ফ্ল্যাট, কত তলায়।' }}</li>
                            <li><strong>{{ $en ? 'Asking Price:' : 'সম্ভাব্য দাম:' }}</strong> {{ $en ? 'Expected total price or per Katha/Sq.ft (and if negotiable).' : 'কাঠা প্রতি বা মোট কত টাকা চাচ্ছেন, আলোচনার সুযোগ আছে কি না।' }}</li>
                            <li><strong>{{ $en ? 'Paper Status:' : 'কাগজপত্রের অবস্থা:' }}</strong> {{ $en ? 'Mutation, Khajna, RAJUK Plan, or CS-SA-RS-BS status.' : 'দলিল, নামজারি (Mutation), হালনাগাদ খাজনা বা রাজউক প্ল্যান আছে কি না।' }}</li>
                            <li><strong>{{ $en ? 'Ownership:' : 'মালিকানা:' }}</strong> {{ $en ? 'Single owner, family joint, or authorized representative.' : 'একক মালিকানা নাকি পারিবারিক/যৌথ মালিকানা।' }}</li>
                            <li><strong>{{ $en ? 'Timeline:' : 'সময়সীমা:' }}</strong> {{ $en ? 'Urgent sale or normal timeline.' : 'জরুরি বিক্রি করতে চান নাকি ভালো দাম পেলে ছাড়বেন।' }}</li>
                            <li><strong>{{ $en ? 'Highlights:' : 'বিশেষ সুবিধা:' }}</strong> {{ $en ? 'Corner plot, South facing, Lift/Generator, or Rental yield.' : 'কর্নার প্লট, দক্ষিণমুখী, গ্যাস/লিফট বা মাসিক ভাড়া আয় থাকলে উল্লেখ করুন।' }}</li>
                        </ol>
                    </div>

                    <!-- PropertyKoi USP #1: Sample Structured Profile Preview (Better than Richsabbir!) -->
                    <div class="bg-slate-900 text-white rounded-3xl p-5 sm:p-6 border border-slate-800 shadow-md space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">✨ {{ $en ? 'PropertyKoi USP Preview' : 'আপনার ভয়েস থেকে যেমন প্রোফাইল হবে' }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold border border-emerald-500/30">✓ Verified Source</span>
                        </div>
                        <div class="bg-slate-800/70 rounded-2xl p-4 space-y-2 border border-slate-700/80">
                            <div class="text-sm font-black text-white">
                                {{ $en ? '5 Katha Corner Residential Plot — Aftabnagar Block E' : 'আফতাবনগর ই-ব্লকে ৫ কাঠা কর্নার আবাসিক প্লট' }}
                            </div>
                            <div class="flex flex-wrap gap-1.5 text-[11px]">
                                <span class="px-2 py-0.5 rounded bg-emerald-900/60 text-emerald-200 border border-emerald-700/50">৳2.20 {{ $en ? 'Crore / Katha' : 'কোটি / কাঠা' }}</span>
                                <span class="px-2 py-0.5 rounded bg-slate-700 text-slate-200">40 ft Road</span>
                                <span class="px-2 py-0.5 rounded bg-slate-700 text-slate-200">Mutation Ready</span>
                            </div>
                            <p class="text-[11px] text-slate-300 m-0 pt-1">
                                {{ $en
                                    ? 'Matched instantly with 14 active verified buyers in our Chahida database!'
                                    : '👉 সাথে সাথে আমাদের ডাটাবেজে থাকা সক্রিয় ক্রেতা চাহিদার (Chahida) সাথে ম্যাচিং শুরু হবে!' }}
                            </p>
                        </div>
                    </div>
                </aside>

            </div>
        </div>
    </section>

    <!-- 3. 3-STEP PROCESS + PROPERTYKOI BETTER USP -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-10">
        <div class="max-w-2xl mb-10">
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">
                {{ $en ? 'Simple 3-Step Flow' : 'তিনটা ধাপ · পাঁচ মিনিট' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black text-white mt-2">
                {{ $en ? 'How PropertyKoi sells faster with zero noise' : 'ভয়েস দেওয়ার পর কী হয়?' }}
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white/5 border border-white/10 rounded-3xl p-6 space-y-3">
                <div class="w-10 h-10 rounded-full bg-white/10 text-white font-black flex items-center justify-center">১</div>
                <h3 class="text-lg font-bold text-white">{{ $en ? 'Record Voice & Attach Docs' : 'ভয়েস ও ছবি পাঠান' }}</h3>
                <p class="text-sm text-slate-300 leading-relaxed">
                    {{ $en
                        ? 'Speak for 2 minutes in Bengali or English and attach available property or deed photos.'
                        : 'মাইক্রোফোনে নিজের মতো করে প্রপার্টির বর্ণনা দিন। সাথে ছবি বা দলিল থাকলে তাও দিন।' }}
                </p>
            </div>
            <div class="bg-emerald-950/50 border border-emerald-500/40 rounded-3xl p-6 space-y-3">
                <div class="w-10 h-10 rounded-full bg-emerald-500 text-slate-950 font-black flex items-center justify-center">২</div>
                <h3 class="text-lg font-bold text-emerald-300">{{ $en ? 'Desk Verification & Buyer Match' : 'প্রোফাইল তৈরি ও বায়ার ম্যাচিং' }}</h3>
                <p class="text-sm text-slate-200 leading-relaxed">
                    {{ $en
                        ? 'PropertyKoi Desk prepares a bilingual verified listing and matches it against our registered Buyer Demand database.'
                        : 'প্রপার্টি কই টিম আপনার ভয়েস শুনে স্বচ্ছ প্রপার্টি প্রোফাইল সাজাবে এবং আমাদের রেজিস্টার্ড বায়ার চাহিদা (Chahida) ডাটাবেজের সাথে ম্যাচ করবে।' }}
                </p>
            </div>
            <div class="bg-white/5 border border-white/10 rounded-3xl p-6 space-y-3">
                <div class="w-10 h-10 rounded-full bg-white/10 text-white font-black flex items-center justify-center">৩</div>
                <h3 class="text-lg font-bold text-white">{{ $en ? 'Verified Buyer Visits Only' : 'শুধুমাত্র সিরিয়াস বায়ার ভিজিট' }}</h3>
                <p class="text-sm text-slate-300 leading-relaxed">
                    {{ $en
                        ? 'We filter out time-wasters and connect you via WhatsApp only with serious, budget-verified buyers & NRBs.'
                        : 'অযথা কলের ঝামেলা ছাড়া কেবল প্রকৃত ও বাজেট-যাচাইকৃত ক্রেতাদের সাথে আপনার WhatsApp-এ সরাসরি ডিলের ব্যবস্থা করা হবে।' }}
                </p>
            </div>
        </div>
    </section>

    <!-- 4. HONESTY / DO & DON'T MATRIX (#promise) -->
    <section id="promise" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="max-w-2xl mb-10">
            <span class="text-xs font-bold uppercase tracking-wider text-amber-300">
                {{ $en ? 'Our Seller Guarantee' : 'আমাদের অঙ্গীকার' }}
            </span>
            <h2 class="text-2xl sm:text-4xl font-black text-white mt-2">
                {{ $en ? 'What we DO, and what we NEVER do.' : 'কী করবো, আর কী কখনো করবো না।' }}
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- DO Card -->
            <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 space-y-4">
                <h3 class="text-lg font-black text-emerald-300 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-full bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-sm">✓</span>
                    <span>{{ $en ? 'What PropertyKoi Will Do' : 'আমরা যা করবো' }}</span>
                </h3>
                <ul class="space-y-3 text-sm text-slate-200 leading-relaxed list-none p-0 m-0">
                    <li class="flex gap-2.5"><span class="text-emerald-400 font-bold">✓</span><span>{{ $en ? 'Build a bilingual (Bengali + English) verified property profile for both local and NRB buyers.' : 'দেশি ও প্রবাসী (NRB) ক্রেতাদের জন্য বাংলা ও ইংরেজি উভয় ভাষায় ভেরিফায়েড প্রোফাইল তৈরি।' }}</span></li>
                    <li class="flex gap-2.5"><span class="text-emerald-400 font-bold">✓</span><span>{{ $en ? 'Cross-match directly against active Buyer Demands (Chahida).' : 'প্রপার্টি কই-এর সক্রিয় বায়ার চাহিদা (Chahida) তালিকার সাথে সরাসরি ম্যাচিং।' }}</span></li>
                    <li class="flex gap-2.5"><span class="text-emerald-400 font-bold">✓</span><span>{{ $en ? 'Pre-verify documents politely so serious buyers gain immediate confidence.' : 'কাগজপত্র যাচাইয়ে সহায়তা—যাতে সিরিয়াস ক্রেতারা দ্রুত সিদ্ধান্ত নিতে পারেন।' }}</span></li>
                    <li class="flex gap-2.5"><span class="text-emerald-400 font-bold">✓</span><span>{{ $en ? 'Keep your phone number & deed papers strictly confidential.' : 'আপনার মোবাইল নম্বর ও দলিলের গোপনীয়তা শতভাগ রক্ষা করা।' }}</span></li>
                </ul>
            </div>

            <!-- NEVER DO Card -->
            <div class="bg-gradient-to-br from-rose-950/40 to-slate-900 border border-rose-500/30 rounded-3xl p-6 sm:p-8 space-y-4">
                <h3 class="text-lg font-black text-rose-300 flex items-center gap-2">
                    <span class="w-7 h-7 rounded-full bg-rose-500/20 text-rose-300 flex items-center justify-center text-sm">✕</span>
                    <span>{{ $en ? 'What We Will NEVER Do' : 'আমরা যা কখনো করবো না' }}</span>
                </h3>
                <ul class="space-y-3 text-sm text-slate-200 leading-relaxed list-none p-0 m-0">
                    <li class="flex gap-2.5"><span class="text-rose-400 font-bold">✕</span><span>{{ $en ? 'Never charge any upfront listing or review fee.' : 'ভয়েস জমা বা প্রপার্টি রিভিউ করার নামে কখনো কোনো অগ্রিম টাকা বা ফি চাওয়া হবে না।' }}</span></li>
                    <li class="flex gap-2.5"><span class="text-rose-400 font-bold">✕</span><span>{{ $en ? 'Never leak or sell your WhatsApp number to third-party brokers.' : 'আপনার অনুমতি ছাড়া কখনো কোনো দালাল বা থার্ড-পার্টির কাছে নাম্বার শেয়ার হবে না।' }}</span></li>
                    <li class="flex gap-2.5"><span class="text-rose-400 font-bold">✕</span><span>{{ $en ? 'Never trap you with fake inflated price promises.' : 'মিথ্যা বেশি দামের লোভ দেখিয়ে বা প্রপার্টির কাগজের ত্রুটি লুকিয়ে ডিল করার চেষ্টা করা হবে না।' }}</span></li>
                    <li class="flex gap-2.5"><span class="text-rose-400 font-bold">✕</span><span>{{ $en ? 'Never spam your phone with irrelevant marketing calls.' : 'অহেতুক ফোন কল বা স্প্যাম মেসেজ দিয়ে বিরক্ত করা হবে না।' }}</span></li>
                </ul>
            </div>
        </div>
    </section>

    <!-- 5. FAQ ACCORDION (#faq) -->
    <section id="faq" class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="text-center mb-8">
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">FAQ</span>
            <h2 class="text-2xl sm:text-3xl font-black text-white mt-1.5">
                {{ $en ? 'Frequently Asked Questions' : 'যা সবাই জানতে চান' }}
            </h2>
        </div>

        @php
            $faqs = [
                [
                    'q_bn' => 'ভয়েস বা তথ্য জমা দিতে কোনো অগ্রিম টাকা বা চার্জ লাগে কি?',
                    'a_bn' => 'না, ভয়েস বা প্রপার্টির তথ্য জমা দেওয়া, রিভিউ এবং প্রোফাইল তৈরি সম্পূর্ণ ফ্রি। প্রপার্টি সফলভাবে বিক্রি বা ডিল সম্পন্ন হলেই কেবল স্বচ্ছ মার্কেটপ্লেস সার্ভিস শর্ত প্রযোজ্য হয়।',
                    'q_en' => 'Is there any upfront fee to submit my property by voice?',
                    'a_en' => 'No. Voice submission, desk review, and profile preparation are completely free. Standard transparent marketplace terms apply only upon successful deal closure.',
                ],
                [
                    'q_bn' => 'আমার হোয়াটসঅ্যাপ নাম্বার ও দলিলের ছবি কি পাবলিকলি শেয়ার করা হবে?',
                    'a_bn' => 'কখনোই না। আপনার ফোন নাম্বার, দলিলের ছবি ও ব্যক্তিগত ভয়েস রেকর্ড কেবল প্রপার্টি কই ডেস্কে সুরক্ষিত থাকে। অনুমতি ছাড়া কোনো দালাল বা অপরিচিত কারও সাথে নাম্বার শেয়ার করা হয় না।',
                    'q_en' => 'Will my WhatsApp number or deed documents be made public?',
                    'a_en' => 'Never. Your phone number, voice recording, and uploaded documents stay encrypted/private with the PropertyKoi Desk and are never leaked to brokers.',
                ],
                [
                    'q_bn' => 'ভয়েসে প্রপার্টি বিক্রির সুবিধা কোন কোন এলাকার জন্য প্রযোজ্য?',
                    'a_bn' => 'প্রধানত ঢাকা ও আশেপাশের প্রাইম এলাকা (বসুন্ধরা, আফতাবনগর, পূর্বাচল, গুলশান, বনানী, উত্তরা, মিরপুর, ধানমন্ডি, কেরানীগঞ্জ) সহ বাংলাদেশের যেকোনো প্রপার্টির জন্য তথ্য জমা দেওয়া যায়।',
                    'q_en' => 'Which locations are supported?',
                    'a_en' => 'Primarily prime Dhaka zones (Bashundhara R/A, Aftabnagar, Purbachal, Gulshan, Banani, Uttara, Mirpur, Dhanmondi, Keraniganj) as well as verified properties across Bangladesh.',
                ],
                [
                    'q_bn' => 'কাগজপত্র সম্পূর্ণ রেডি না থাকলে বা প্রবাসী (NRB) হলে কি আবেদন করা যাবে?',
                    'a_bn' => 'হ্যাঁ, কাগজপত্রে কোনো ঘাটতি থাকলে তা ভয়েসে খুলে বলুন—আমাদের টিম সমাধানের পথ দেখিয়ে দেবে। প্রবাসীরাও যেকোনো দেশ থেকে ভয়েস বা ইংরেজি ফর্মে প্রপার্টির তথ্য জমা দিতে পারবেন।',
                    'q_en' => 'Can I submit if my paperwork is incomplete or if I am an NRB living abroad?',
                    'a_en' => 'Yes! Mention any pending mutation/paperwork honestly in your voice note so we can guide you. NRBs abroad can submit from anywhere using +country code WhatsApp.',
                ],
                [
                    'q_bn' => 'ফোনের মাইক্রোফোন কাজ না করলে কী করবো?',
                    'a_bn' => 'ব্রাউজার মাইক কাজ না করলে আগে রেকর্ড করা অডিও ফাইল আপলোড করতে পারবেন, নিচে টেক্সট বক্সে সংক্ষেপে লিখে দিতে পারবেন অথবা সরাসরি ১-ক্লিকে হোয়াটসঅ্যাপে ভয়েস মেসেজ পাঠাতে পারবেন।',
                    'q_en' => 'What if my browser microphone fails or is blocked?',
                    'a_en' => 'You can upload a pre-recorded audio file, type your details in the fallback text box, attach photos/deeds, or send a 1-click WhatsApp voice note.',
                ],
            ];
        @endphp

        <div class="space-y-3">
            @foreach($faqs as $f)
                <details class="group bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <summary class="flex items-center justify-between gap-4 p-5 text-sm sm:text-base font-bold text-white cursor-pointer list-none">
                        <span>{{ $en ? $f['q_en'] : $f['q_bn'] }}</span>
                        <span class="text-emerald-400 text-xl font-black transition-transform group-open:rotate-45">+</span>
                    </summary>
                    <div class="px-5 pb-5 text-sm text-slate-300 leading-relaxed border-t border-white/10 pt-3">
                        {{ $en ? $f['a_en'] : $f['a_bn'] }}
                    </div>
                </details>
            @endforeach
        </div>

        <div class="mt-10 text-center">
            <a href="#voice-submit"
               class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white text-slate-950 hover:bg-emerald-300 font-black text-sm transition shadow-lg">
                <span>{{ $en ? 'Back to Form & Submit' : 'ফর্মে ফিরে যাই, জমা দিন' }} &uarr;</span>
            </a>
        </div>
    </section>

    <!-- Scroll-Aware Floating Bottom CTA Pill -->
    <div id="pk-voice-float"
         aria-hidden="true"
         class="fixed bottom-20 md:bottom-6 right-4 left-4 md:left-auto z-30 transition-all duration-300 translate-y-24 opacity-0 pointer-events-none">
        <a href="#voice-submit"
           class="w-full md:w-auto flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-black text-sm shadow-2xl border border-emerald-400/50 transition">
            <span>🎙️</span>
            <span>{{ $en ? 'Submit Property by Voice' : 'প্রপার্টি জমা দিন' }} &uarr;</span>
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
            sellerName: '',
            whatsappNumber: '',
            email: '',
            textNote: '',
            website: '',
            agree: false,

            recording: false,
            hasAudio: false,
            audioBlob: null,
            audioExt: 'webm',
            audioPreviewUrl: null,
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

            get formattedTimer() {
                const m = String(Math.floor(this.durationSec / 60)).padStart(2, '0');
                const s = String(this.durationSec % 60).padStart(2, '0');
                const raw = m + ':' + s;
                return this.isEn ? raw : this.toBn(raw);
            },

            get recorderHelpText() {
                if (this.micError) {
                    return this.micError;
                }
                if (this.recording) {
                    return this.isEn
                        ? 'Recording... Speak naturally. Tap the red button again when finished.'
                        : 'রেকর্ড হচ্ছে... নিজের মতো করে বলেন। শেষ হলে লাল বাটনে আবার চাপ দিন।';
                }
                if (this.hasAudio) {
                    return this.isEn
                        ? 'Recorded! Listen once below, and if satisfied, submit your details.'
                        : 'রেকর্ড হয়ে গেছে। একবার শুনে দেখেন। ঠিক থাকলে নিচে জমা দিন।';
                }
                return this.isEn
                    ? 'Tap the button and start speaking. Tap again to stop. Maximum 8 minutes.'
                    : 'বাটনে চাপ দিয়ে বলা শুরু করেন। শেষ হলে আবার চাপ দেন। সর্বোচ্চ ৮ মিনিট।';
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
                        ? 'In-browser recording is not supported here. Please upload an audio file or message on WhatsApp.'
                        : 'এই ব্রাউজারে সরাসরি রেকর্ড হচ্ছে না। নিচের "অডিও ফাইল দিন" ব্যবহার করেন, অথবা WhatsApp-এ ভয়েস পাঠান।';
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
                    this.audioExt = chosen ? chosen.ext : 'webm';
                    this.mediaRecorder = new MediaRecorder(stream, opts);

                    this.mediaRecorder.ondataavailable = (e) => {
                        if (e.data && e.data.size > 0) this.audioChunks.push(e.data);
                    };

                    this.mediaRecorder.onstop = () => {
                        const type = chosen ? chosen.mime : 'audio/webm';
                        this.audioBlob = new Blob(this.audioChunks, { type });
                        if (this.audioPreviewUrl) URL.revokeObjectURL(this.audioPreviewUrl);
                        this.audioPreviewUrl = URL.createObjectURL(this.audioBlob);
                        this.hasAudio = true;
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
                if (this.audioPreviewUrl) URL.revokeObjectURL(this.audioPreviewUrl);
                this.audioPreviewUrl = null;
                this.audioBlob = null;
                this.hasAudio = false;
                this.durationSec = 0;
            },

            handleAudioFile(e) {
                const file = e.target.files && e.target.files[0];
                if (!file) return;
                if (file.size > 40 * 1024 * 1024) {
                    this.micError = this.isEn ? 'Audio file too large (max 40MB).' : 'ফাইলটা অনেক বড় (৪০ MB এর বেশি)। ছোট একটা ভয়েস দেন।';
                    return;
                }
                this.micError = '';
                this.errors.voice = '';
                this.audioBlob = file;
                this.audioExt = (file.name.split('.').pop() || 'mp3').toLowerCase();
                if (this.audioPreviewUrl) URL.revokeObjectURL(this.audioPreviewUrl);
                this.audioPreviewUrl = URL.createObjectURL(file);
                this.hasAudio = true;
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
                    this.errors.name = this.isEn ? 'Please enter your name.' : 'আপনার নামটা লিখেন।';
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
                        : 'WhatsApp নাম্বারটা ঠিকমতো দেন, যেমন 1711XXXXXX।';
                }

                if (!this.hasAudio && this.textNote.trim().length < 10 && this.mediaItems.length === 0) {
                    this.errors.voice = this.isEn
                        ? 'Please record a voice note, write brief details, or attach property photos.'
                        : 'ভয়েসে প্রপার্টির কথা বলেন, অথবা নিচের ঘরে একটু লিখে দেন।';
                }

                if (!this.agree) {
                    this.errors.agree = this.isEn ? 'Please check the consent box before submitting.' : 'পাঠানোর আগে টিক চিহ্নটা দেন।';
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
                    const fd = new FormData();
                    fd.append('_token', this.csrfToken);
                    fd.append('seller_name', this.sellerName.trim());
                    fd.append('whatsapp_number', this.normalizeDigits(this.whatsappNumber).trim());
                    fd.append('email', this.email.trim());
                    fd.append('property_type', this.propertyType);
                    fd.append('text_note', this.textNote.trim());
                    fd.append('secs', String(this.durationSec));
                    fd.append('media_count', String(this.mediaItems.length));
                    fd.append('agree', this.agree ? '1' : '0');
                    fd.append('website', this.website);
                    if (this.audioBlob) {
                        fd.append('audio', this.audioBlob, 'voice.' + this.audioExt);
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

                    // Phase 2: Sequential media uploads with progress bars
                    if (this.mediaItems.length > 0 && token !== 'noop') {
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

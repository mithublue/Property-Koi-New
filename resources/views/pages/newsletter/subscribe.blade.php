@extends('layouts.app', ['seo' => $seo])

@section('content')
<div class="w-full min-h-screen bg-slate-50">

    <!-- Full-Width High-Conversion Split Hero -->
    <section class="w-full bg-gradient-to-br from-slate-950 via-slate-900 to-emerald-950 text-white relative overflow-hidden">
        <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-20">

            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 text-xs text-slate-400 mb-8" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-emerald-400 transition">হোম</a>
                <span>/</span>
                <span class="text-emerald-300 font-semibold">নিউজলেটার</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left: Value Proposition -->
                <div class="lg:col-span-7 space-y-6">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                        PropertyKoi ফ্রি ডেইলি প্রপার্টি নিউজলেটার
                    </span>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight m-0">
                        বাংলাদেশের সেরা প্রপার্টি গাইড ও বাজারদর সরাসরি আপনার <span class="text-emerald-400">ইনবক্সে পান</span>
                    </h1>

                    <p class="text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl m-0">
                        ফ্ল্যাট বা জমি কেনার আগে প্রতারণা এড়ানো, দলিল-খতিয়ান যাচাই, রাজউক প্ল্যান এপ্রুভাল, কনস্ট্রাকশন ও ইন্টেরিয়র খরচের আসল হিসাব — প্রতিদিন সহজ বাংলায় পড়ুন।
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 text-sm text-slate-200">
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>সম্পূর্ণ প্রপার্টি গাইড ও চেকলিস্ট</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>লিগ্যাল, দলিল ও নামজারি টিপস</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>রাজউক এপ্রুভাল ও কনস্ট্রাকশন গাইড</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>ইন্টেরিয়র ও ঢাকা মার্কেট আপডেট</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-slate-400">
                        <span>১০০% ফ্রি সাবস্ক্রিপশন</span>
                        <span>•</span>
                        <span>কোনো স্প্যাম নয়</span>
                        <span>•</span>
                        <span>১ ক্লিকে আনসাবস্ক্রাইব</span>
                    </div>
                </div>

                <!-- Right: High-Visibility Elevated Form Card -->
                <div class="lg:col-span-5">
                    <div class="bg-white text-slate-900 rounded-3xl shadow-2xl ring-4 ring-emerald-400/25 p-6 sm:p-8 space-y-4">
                        <div class="space-y-1">
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-extrabold">
                                এখনই যুক্ত হোন
                            </span>
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 m-0">
                                ফ্রি নিউজলেটার সাবস্ক্রাইব করুন
                            </h2>
                            <p class="text-xs text-slate-500 m-0">
                                মাত্র ১০ সেকেন্ডে সাবস্ক্রাইব করুন এবং প্রতিদিন নতুন গাইড পান।
                            </p>
                        </div>

                        @if ($form)
                            <div class="[&_.adm-newsletter-form-wrap]:my-0 [&_.adm-newsletter-form-wrap]:p-0 [&_.adm-newsletter-form-wrap]:bg-transparent [&_.adm-newsletter-form-wrap]:border-0">
                                <x-newsletter-form :key="$form->public_key" />
                            </div>
                        @else
                            <div class="p-5 bg-amber-50 border border-amber-200 rounded-2xl text-center text-sm font-semibold text-amber-800">
                                নিউজলেটার সাবস্ক্রিপশন ফর্ম শীঘ্রই চালু হচ্ছে।
                            </div>
                        @endif

                        <p class="text-[11px] text-slate-400 text-center m-0 pt-1">
                            আপনার ইমেইল সম্পূর্ণ নিরাপদ থাকবে এবং কখনোই তৃতীয় পক্ষের সাথে শেয়ার করা হবে না।
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Full-Width Feature Highlights -->
    <section class="w-full bg-white border-b border-slate-200">
        <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <div class="text-sm font-extrabold text-slate-900">প্রপার্টি ক্রয় কনসালটেন্সি</div>
                    <p class="text-xs text-slate-600 m-0 leading-relaxed">ঢাকার সেরা এলাকায় বাজেট অনুযায়ী ফ্ল্যাট ও প্লট কেনার বাস্তব গাইড।</p>
                </div>
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <div class="text-sm font-extrabold text-slate-900">লিগ্যাল ও দলিল যাচাই</div>
                    <p class="text-xs text-slate-600 m-0 leading-relaxed">খতিয়ান, নামজারি, রেজিস্ট্রেশন খরচ ও আইনি ঝুঁকি এড়ানোর চেকলিস্ট।</p>
                </div>
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <div class="text-sm font-extrabold text-slate-900">ডেভেলপমেন্ট ও রাজউক</div>
                    <p class="text-xs text-slate-600 m-0 leading-relaxed">রাজউক প্ল্যান এপ্রুভাল, ড্যাপ নিয়মাবলী ও কনস্ট্রাকশন খরচের বিশ্লেষণ।</p>
                </div>
                <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <div class="text-sm font-extrabold text-slate-900">ইন্টেরিয়র ও রেনোভেশন</div>
                    <p class="text-xs text-slate-600 m-0 leading-relaxed">ফ্ল্যাট ডেকোরেশন, রেনোভেশন ও মেটেরিয়াল কোয়ালিটি যাচাইয়ের টিপস।</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Full-Width Recent Published Guides Preview -->
    @if ($recentGuides->isNotEmpty())
        <section class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 m-0">সাম্প্রতিক প্রকাশিত প্রপার্টি গাইড</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-0">সাবস্ক্রাইব করলে এমন বিস্তারিত গাইড নিয়মিত আপনার ইমেইলে পাবেন</p>
                </div>
                <a href="{{ route('guides.index') }}" class="px-4 py-2 bg-slate-900 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition">
                    সব গাইড দেখুন &rarr;
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($recentGuides as $guide)
                    <a href="{{ route('guides.show', $guide->slug) }}"
                       class="group block bg-white rounded-2xl border border-slate-200 hover:border-emerald-500 shadow-xs hover:shadow-md overflow-hidden transition">
                        <div class="aspect-video bg-slate-100 overflow-hidden">
                            <img src="{{ $guide->cover_url }}" alt="{{ $guide->title }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-5 space-y-2">
                            <div class="text-sm font-extrabold text-slate-900 group-hover:text-emerald-700 line-clamp-2">{{ $guide->title }}</div>
                            <p class="text-xs text-slate-500 line-clamp-3 m-0 leading-relaxed">{{ $guide->excerpt }}</p>
                            <div class="text-xs font-bold text-emerald-700 pt-1">গাইড পড়ুন &rarr;</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

</div>
@endsection

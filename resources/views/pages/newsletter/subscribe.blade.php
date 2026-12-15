@extends('layouts.app', ['seo' => $seo])

@section('content')
<div class="bg-gradient-to-b from-emerald-50/60 via-white to-slate-50 min-h-screen py-10 sm:py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-slate-500" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-emerald-600 transition">হোম</a>
            <span>/</span>
            <span class="text-slate-800 font-semibold">নিউজলেটার</span>
        </nav>

        <!-- Hero & Subscription Form Card -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-lg overflow-hidden">
            <div class="bg-slate-900 text-white p-7 sm:p-10 text-center space-y-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                    PropertyKoi ফ্রি প্রপার্টি গাইড নিউজলেটার
                </span>
                <h1 class="text-2xl sm:text-4xl font-black tracking-tight leading-tight m-0">
                    প্রতিদিনের প্রপার্টি গাইড সরাসরি আপনার <span class="text-emerald-400">ইমেইলে পান</span>
                </h1>
                <p class="text-sm sm:text-base text-slate-300 max-w-2xl mx-auto m-0 leading-relaxed">
                    জমি ও ফ্ল্যাট ক্রয় কনসালটেন্সি, দলিল-নামজারি ও লিগ্যাল টিপস, রাজউক অনুমোদন, বিল্ডিং কনস্ট্রাকশন এবং ইন্টেরিয়র ডিজাইনের নির্ভরযোগ্য গাইড — একদম ফ্রি।
                </p>
            </div>

            <div class="p-6 sm:p-10">
                @if ($form)
                    <div class="max-w-xl mx-auto">
                        <x-newsletter-form :key="$form->public_key" />
                    </div>
                @else
                    <div class="max-w-xl mx-auto p-6 bg-slate-50 border border-slate-200 rounded-2xl text-center text-sm text-slate-600">
                        নিউজলেটার সাবস্ক্রিপশন ফর্ম শীঘ্রই চালু হচ্ছে।
                    </div>
                @endif

                <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4 pt-6 border-t border-slate-100 text-xs text-slate-600">
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <div class="font-extrabold text-slate-900 mb-1">সম্পূর্ণ প্রপার্টি গাইড</div>
                        <div>ফ্ল্যাট ও জমি কেনার আসল হিসাব ও চেকলিস্ট সরাসরি ইনবক্সে।</div>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <div class="font-extrabold text-slate-900 mb-1">লিগ্যাল ও রাজউক আপডেট</div>
                        <div>দলিল যাচাই, নামজারি, ভ্যাট-ট্যাক্স ও রাজউক প্ল্যানের সঠিক নিয়ম।</div>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <div class="font-extrabold text-slate-900 mb-1">কোনো স্প্যাম নয়</div>
                        <div>এক ক্লিকেই যেকোনো সময় আনসাবস্ক্রাইব করার সুবিধা।</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Published Guides Preview -->
        @if ($recentGuides->isNotEmpty())
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg sm:text-xl font-black text-slate-900 m-0">সাম্প্রতিক প্রকাশিত প্রপার্টি গাইড</h2>
                    <a href="{{ route('guides.index') }}" class="text-xs font-bold text-emerald-700 hover:underline">সব গাইড দেখুন &rarr;</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ($recentGuides as $guide)
                        <a href="{{ route('guides.show', $guide->slug) }}"
                           class="block bg-white rounded-2xl border border-slate-200 hover:border-emerald-400 shadow-xs p-5 transition space-y-2">
                            <div class="text-sm font-extrabold text-slate-900 line-clamp-2">{{ $guide->title }}</div>
                            <p class="text-xs text-slate-500 line-clamp-3 m-0">{{ $guide->excerpt }}</p>
                            <div class="text-xs font-bold text-emerald-700 pt-1">গাইড পড়ুন &rarr;</div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</div>
@endsection

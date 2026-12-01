@extends('layouts.app')

@section('content')
@php
    $isEnglish = app()->getLocale() === 'en';
    $t = fn (string $bn, string $en): string => $isEnglish ? $en : $bn;
    $localePrefix = $isEnglish ? 'en' : 'bn';
@endphp

<div class="bg-slate-50 pb-24">
    @if($isPreview)
        <div class="bg-amber-500 text-amber-950 text-center text-xs font-bold py-2 px-4">👁 {{ $t('প্রিভিউ — শুধু অ্যাডমিন দেখছেন', 'Preview — admins only') }}</div>
    @endif

    <div class="max-w-4xl mx-auto px-4 pt-6">
        <nav aria-label="Breadcrumb" class="text-xs text-slate-500 mb-3">
            <ol class="flex flex-wrap items-center gap-1">
                @foreach($breadcrumbs as $crumb)
                    <li class="flex items-center gap-1">
                        @if(!$loop->last)<a href="{{ $crumb['url'] }}" class="hover:text-rose-700">{{ $crumb['name'] }}</a><span aria-hidden="true">›</span>
                        @else<span class="text-slate-700 font-semibold" aria-current="page">{{ $crumb['name'] }}</span>@endif
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="flex items-start gap-3">
            <x-market-flag :code="$market['code']" class="w-9 h-6 mt-1" />
            <div class="flex-1">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">
                    {{ $isEnglish ? 'Guides: buying property in ' . $market['name']['en'] : $market['name']['bn_in'] . ' প্রপার্টি কেনার গাইড' }}
                </h1>
                <p class="mt-2 text-slate-600">{{ $t('কেনার ধাপ, দলিল যাচাই, শহর বাছাই, খরচ ও নিরাপদ পেমেন্ট — বাংলাদেশি ও প্রবাসী ক্রেতার জন্য সহজ বাংলায়।', 'Process, title deed checks, choosing a city, costs and safe payments — written for Bangladeshi and NRB buyers.') }}</p>
            </div>
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/guides', $isEnglish ? 'bn' : 'en') }}" class="text-xs font-semibold px-3 py-1.5 rounded-full border border-slate-300 bg-white text-slate-700 shrink-0">{{ $isEnglish ? 'বাংলায়' : 'English' }}</a>
        </div>

        @if($guides->isEmpty())
            <div class="mt-6 bg-white border border-dashed border-slate-300 rounded-2xl p-8 text-center">
                <p class="font-bold text-slate-800">{{ $t('গাইড শীঘ্রই আসছে', 'Guides coming soon') }}</p>
                <p class="text-sm text-slate-600 mt-1">{{ $t('এর মধ্যে প্রশ্ন থাকলে চাহিদা ফর্মে লিখুন — আমরা উত্তর দেব।', 'Meanwhile, send your question with the request form — we will reply.') }}</p>
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $localePrefix) }}" class="mt-4 min-h-11 inline-flex items-center px-5 rounded-xl bg-rose-600 text-white font-bold text-sm">📝 {{ $t('প্রশ্ন / চাহিদা জানান', 'Ask / tell us your needs') }}</a>
            </div>
        @else
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach($guides as $guide)
                    <a href="{{ route('guides.show', $guide->slug) }}" class="group block bg-white border border-slate-200 rounded-2xl overflow-hidden hover:shadow-lg transition-shadow">
                        @if($guide->cover_url ?? $guide->cover_image)
                            <img src="{{ $guide->cover_url ?? $guide->cover_image }}" alt="" loading="lazy" class="w-full aspect-[1200/630] object-cover bg-slate-100">
                        @endif
                        <div class="p-4">
                            <p class="font-bold text-slate-900 leading-snug group-hover:text-rose-700">{{ $guide->title }}</p>
                            @if($guide->excerpt)<p class="text-sm text-slate-600 mt-1 line-clamp-3">{{ $guide->excerpt }}</p>@endif
                            <p class="text-xs text-slate-500 mt-2">⏱ {{ $guide->reading_time_min }} {{ $t('মিনিট', 'min') }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'], $localePrefix) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 font-bold text-slate-900 hover:border-rose-300">🏠 {{ $t('লিস্টিং দেখুন', 'See listings') }}</a>
            @if($market['code'] === 'TR')
                <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/cost-calculator', $localePrefix) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 font-bold text-slate-900 hover:border-rose-300">🧮 {{ $t('মোট খরচ ক্যালকুলেটর', 'Cost calculator') }}</a>
            @endif
            <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug'] . '/chahida', $localePrefix) }}" class="block bg-white border border-slate-200 rounded-2xl p-4 font-bold text-slate-900 hover:border-rose-300">📝 {{ $t('চাহিদা জানান', 'Tell us your needs') }}</a>
        </div>
    </div>
</div>
@endsection

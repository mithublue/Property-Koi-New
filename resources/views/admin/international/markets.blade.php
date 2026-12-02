@extends('layouts.admin')

@section('title', 'মার্কেট, রেট ও আইনি তথ্য')
@section('page_title', '🌍 মার্কেট, এক্সচেঞ্জ রেট ও আইনি তথ্য')

@php
    $field = 'w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none';
    $label = 'block text-xs font-semibold text-slate-700 mb-1';
@endphp

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    @if(session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('admin.international.markets.update') }}" class="space-y-6">
        @csrf
        <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">মার্কেট চালু / বন্ধ</h3>
            <p class="text-xs text-slate-600">লাইভ না করা পর্যন্ত পেজগুলো শুধু অ্যাডমিন দেখতে পারবেন এবং সার্চ ইঞ্জিনে noindex থাকবে। লাইভ করার আগে লিগ্যাল ডিসক্লেইমার ও হাব পেজের লেখা অনুমোদন করে নিন।</p>
            @foreach($markets as $code => $market)
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end p-3 rounded-xl border border-slate-200">
                    <label class="flex items-center gap-3 text-sm font-bold">
                        <input type="checkbox" name="live[{{ $code }}]" value="1" @checked($market['is_live_now']) class="w-5 h-5 accent-emerald-600">
                        <x-market-flag :code="$code" class="w-6 h-4" /> {{ $market['name']['bn'] }} লাইভ
                    </label>
                    <div>
                        <label class="{{ $label }}">এই মার্কেটের WhatsApp (খালি = সাইটের ডিফল্ট)</label>
                        <input name="whatsapp[{{ $code }}]" value="{{ $market['whatsapp'] }}" placeholder="+90... বা 01..." class="{{ $field }}">
                    </div>
                    <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug']) }}" target="_blank" class="text-xs text-indigo-700 hover:underline">পেজ দেখুন ↗</a>
                </div>
            @endforeach
        </section>

        <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">এক্সচেঞ্জ রেট (১ ইউনিট = কত টাকা)</h3>
            <p class="text-xs text-slate-600">শুধু "≈ ৳" আনুমানিক হিসাব দেখাতে ব্যবহার হয়। খালি রাখলে টাকার হিসাব দেখাবে না। সর্বশেষ আপডেট: <strong>{{ $ratesUpdatedAt ?: 'কখনো না' }}</strong> ({{ $ratesSource }})</p>
            <label class="flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="fx_auto_sync" value="1" @checked($fxAutoSync) class="w-4 h-4 accent-emerald-600">
                প্রতিদিন সকাল ৬টায় অটো আপডেট (open.er-api.com থেকে)
            </label>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($rates as $currency => $rate)
                    <div>
                        <label class="{{ $label }}">1 {{ $currency }} = ? BDT</label>
                        <input name="rates[{{ $currency }}]" type="number" step="0.0001" min="0" value="{{ $rate }}" class="{{ $field }}">
                    </div>
                @endforeach
            </div>
        </section>

        <button class="px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm">💾 মার্কেট সেটিংস সংরক্ষণ</button>
    </form>

    <form method="POST" action="{{ route('admin.international.rates.sync') }}">
        @csrf
        <button class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50">🔄 এখনই রেট আপডেট করুন</button>
    </form>

    <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <div class="border-b border-slate-100 pb-2">
            <h3 class="text-sm font-bold text-slate-800">আইনি ও মার্কেট তথ্য (Market facts)</h3>
            <p class="text-xs text-slate-600 mt-1">নাগরিকত্বের সীমা, ট্যাক্স, ফি — সব সংখ্যা এখানে, অফিসিয়াল সোর্স লিংক ও যাচাইয়ের তারিখসহ। ৯০ দিনের পুরোনো হলে লাল দেখাবে।
                সাইট এখন এই key গুলো ব্যবহার করে (TR):
                @foreach(['citizenship_min_investment_usd', 'tapu_fee_percent', 'valuation_report_fee_usd', 'legal_fee_percent', 'agency_commission_percent', 'notary_translation_fee_usd', 'annual_property_tax_percent'] as $usedKey)
                    <code class="bg-slate-100 px-1 rounded">{{ $usedKey }}</code>
                @endforeach
                — % এর জন্য শুধু সংখ্যা লিখুন (যেমন 4 মানে 4%)।</p>
        </div>

        <div class="overflow-x-auto">
            <form method="POST" action="{{ route('admin.international.facts.check') }}" class="p-2 flex items-center justify-between gap-2 bg-slate-50 border-b border-slate-100">
                @csrf
                <span class="text-xs text-slate-600">প্রতিদিন সকাল ৬:৩০-এ সোর্স পেজগুলো নিজে থেকে চেক হয়। কিছু বদলালে এখানে চিহ্ন আর টেলিগ্রামে খবর আসবে। সংখ্যা নিজে থেকে বদলায় না।</span>
                <button class="shrink-0 text-xs font-bold px-3 py-1.5 rounded-lg bg-slate-900 text-white">এখনই চেক করুন</button>
            </form>
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-600 bg-slate-50">
                    <tr><th class="text-left p-2">দেশ</th><th class="text-left p-2">Key / লেবেল</th><th class="text-left p-2">মান</th><th class="text-left p-2">সোর্স</th><th class="text-left p-2">যাচাই</th><th class="p-2"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($facts as $fact)
                        <tr class="{{ $fact->isStale() ? 'bg-red-50/60' : '' }}">
                            <td class="p-2 font-bold">{{ $fact->country }}</td>
                            <td class="p-2"><code class="text-xs">{{ $fact->key }}</code><br><span class="text-xs text-slate-500">{{ $fact->label_bn ?: $fact->label_en }}</span></td>
                            <td class="p-2 font-bold">{{ $fact->value }} {{ $fact->value_type === 'percent' ? '%' : $fact->currency }}</td>
                            <td class="p-2 text-xs">@if($fact->source_url)<a href="{{ $fact->source_url }}" target="_blank" rel="noopener" class="text-indigo-700 hover:underline">{{ $fact->source_name ?: 'লিংক' }} ↗</a>@else<span class="text-red-600">সোর্স নেই</span>@endif</td>
                            <td class="p-2 text-xs {{ $fact->isStale() ? 'text-red-700 font-bold' : 'text-slate-600' }}">{{ optional($fact->verified_at)->format('d M Y') ?: 'যাচাই হয়নি' }}{{ $fact->isStale() ? ' ⚠️' : '' }}
                                @if($fact->needs_review)<span class="block mt-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-bold">সোর্স পেজ বদলেছে — আবার দেখুন</span>@endif
                                <span class="block text-[10px] text-slate-400">অটো চেক: {{ $fact->source_checked_at ? $fact->source_checked_at->diffForHumans() : 'হয়নি — সাইট খোলা যায় না, হাতে দেখুন' }}</span></td>
                            <td class="p-2 text-right space-y-1">
                                @if($fact->needs_review)
                                    <form method="POST" action="{{ route('admin.international.facts.reviewed', $fact) }}">
                                        @csrf
                                        <button class="text-xs font-bold px-2 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700">দেখেছি, ঠিক আছে</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.international.facts.destroy', $fact) }}" onsubmit="return confirm('মুছে ফেলবেন?')">
                                    @csrf @method('DELETE')
                                    <button class="text-xs text-red-600 hover:underline">মুছুন</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-4 text-center text-slate-500 text-xs">কোনো তথ্য নেই। নিচের ফর্মে যোগ করুন।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.international.facts.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
            @csrf
            <p class="md:col-span-4 text-xs font-bold text-slate-700">➕ তথ্য যোগ / আপডেট (একই দেশ + key থাকলে আপডেট হবে)</p>
            <div><label class="{{ $label }}">দেশ</label><select name="country" class="{{ $field }}"><option value="TR">TR</option><option value="MY">MY</option></select></div>
            <div><label class="{{ $label }}">Key *</label><input name="key" required placeholder="citizenship_min_investment_usd" class="{{ $field }}"></div>
            <div><label class="{{ $label }}">মান *</label><input name="value" required class="{{ $field }}"></div>
            <div><label class="{{ $label }}">ধরন</label><select name="value_type" class="{{ $field }}"><option value="number">সংখ্যা</option><option value="money">টাকা/মুদ্রা</option><option value="percent">শতাংশ</option><option value="text">টেক্সট</option></select></div>
            <div><label class="{{ $label }}">মুদ্রা</label><select name="currency" class="{{ $field }}"><option value="">—</option><option>USD</option><option>TRY</option><option>MYR</option><option>BDT</option></select></div>
            <div><label class="{{ $label }}">লেবেল (বাংলা)</label><input name="label_bn" class="{{ $field }}"></div>
            <div><label class="{{ $label }}">লেবেল (English)</label><input name="label_en" class="{{ $field }}"></div>
            <div><label class="{{ $label }}">যাচাইয়ের তারিখ</label><input name="verified_at" type="date" value="{{ now()->format('Y-m-d') }}" class="{{ $field }}"></div>
            <div class="md:col-span-2"><label class="{{ $label }}">সোর্সের নাম</label><input name="source_name" placeholder="যেমন: Tapu ve Kadastro Genel Müdürlüğü" class="{{ $field }}"></div>
            <div class="md:col-span-2"><label class="{{ $label }}">অফিসিয়াল সোর্স লিংক</label><input name="source_url" type="url" placeholder="https://..." class="{{ $field }}"></div>
            <div class="md:col-span-4"><label class="{{ $label }}">নোট</label><input name="notes" class="{{ $field }}"></div>
            <div class="md:col-span-4"><button class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-bold">সংরক্ষণ</button></div>
        </form>
    </section>
</div>
@endsection

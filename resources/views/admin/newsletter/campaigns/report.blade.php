@extends('layouts.admin')

@section('title', 'রিপোর্ট — ' . $campaign->title)
@section('page_title', 'ক্যাম্পেইন ওপেন ট্র্যাকিং রিপোর্ট')

@section('content')
@php
    $radius = 52;
    $circumference = 2 * M_PI * $radius;
    $openDash = ($stats['openRate'] / 100) * $circumference;
    $unopenDash = max(0, $circumference - $openDash);
@endphp
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.newsletter.dashboard') }}" class="text-xs font-bold text-slate-500 hover:text-slate-900">&larr; ড্যাশবোর্ডে ফিরুন</a>
            <h2 class="text-lg font-extrabold text-slate-900 mt-1 mb-0">{{ $campaign->title }}</h2>
            <p class="text-xs text-slate-500 m-0">
                Subject: <strong>{{ $campaign->subject ?: $campaign->title }}</strong>
                • স্ট্যাটাস: <strong class="uppercase">{{ $campaign->status }}</strong>
                @if ($campaign->started_at)
                    • শুরু: {{ $campaign->started_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('admin.newsletter.campaigns.edit', $campaign) }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl font-bold">ক্যাম্পেইন এডিট</a>
            <a href="{{ route('admin.newsletter.campaigns.report.export', ['campaign' => $campaign, 'filter' => $filter]) }}"
               class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold">
                ⬇ CSV এক্সপোর্ট ({{ $filter }})
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">মোট পাঠানো (Sent)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['sent'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Queued: {{ $stats['queued'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 p-4">
            <div class="text-[11px] font-bold text-emerald-700">ওপেন রেট (Open Rate)</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($stats['openRate'], 2) }}%</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ $stats['uniqueOpens'] }} জন ইউনিক ওপেন</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">মোট ওপেন সংখ্যা</div>
            <div class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $stats['totalOpens'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">একাধিকবার ওপেনসহ</div>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 p-4">
            <div class="text-[11px] font-bold text-amber-700">ওপেন করেনি (Unopened)</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['unopened'] }}</div>
            <div class="text-[11px] text-slate-500 mt-0.5">{{ number_format($stats['unopenedRate'], 2) }}% খোলেনি</div>
        </div>
        <div class="bg-white rounded-2xl border border-rose-200 p-4">
            <div class="text-[11px] font-bold text-rose-700">ব্যর্থ (Failed)</div>
            <div class="text-2xl font-extrabold text-rose-700 mt-1">{{ $stats['failed'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Skipped: {{ $stats['skipped'] }}</div>
        </div>
    </div>

    <!-- Visual Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Donut Chart: Opened vs Unopened -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 flex flex-col items-center justify-center space-y-4">
            <h3 class="text-sm font-extrabold text-slate-900 m-0 self-start">ওপেন বনাম আনওপেন অনুপাত</h3>
            <div class="relative w-36 h-36 flex items-center justify-center">
                <svg class="w-36 h-36 -rotate-90" viewBox="0 0 128 128">
                    <circle cx="64" cy="64" r="{{ $radius }}" fill="none" stroke="#fef3c7" stroke-width="14" />
                    <circle cx="64" cy="64" r="{{ $radius }}" fill="none" stroke="#059669" stroke-width="14"
                            stroke-dasharray="{{ number_format($openDash, 2, '.', '') }} {{ number_format($unopenDash, 2, '.', '') }}"
                            stroke-linecap="round" />
                </svg>
                <div class="absolute text-center">
                    <div class="text-xl font-extrabold text-slate-900">{{ number_format($stats['openRate'], 1) }}%</div>
                    <div class="text-[10px] font-bold text-slate-500">Opened</div>
                </div>
            </div>
            <div class="w-full space-y-1.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block"></span> ওপেন করেছে</span>
                    <strong>{{ $stats['uniqueOpens'] }} ({{ number_format($stats['openRate'], 1) }}%)</strong>
                </div>
                <div class="flex items-center justify-between">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-300 inline-block"></span> ওপেন করেনি</span>
                    <strong>{{ $stats['unopened'] }} ({{ number_format($stats['unopenedRate'], 1) }}%)</strong>
                </div>
            </div>
        </div>

        <!-- Bar Chart: Open Activity Timeline -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900 m-0">কখন ওপেন হয়েছে (Open Timeline — ঢাকার সময়)</h3>
                <span class="text-[11px] text-slate-400">মোট {{ $stats['totalOpens'] }} বার ওপেন</span>
            </div>

            @if (empty($timeline))
                <div class="h-44 flex items-center justify-center text-xs text-slate-400 bg-slate-50 rounded-2xl">
                    এখনো কোনো ওপেন ইভেন্ট রেকর্ড হয়নি।
                </div>
            @else
                <div class="h-48 flex items-end gap-2 pt-6 pb-2 px-2 bg-slate-50 rounded-2xl overflow-x-auto">
                    @foreach ($timeline as $label => $count)
                        @php $pct = max(8, (int) round(($count / $timelineMax) * 100)); @endphp
                        <div class="flex-1 min-w-[44px] flex flex-col items-center gap-1.5 h-full justify-end">
                            <span class="text-[10px] font-extrabold text-emerald-700">{{ $count }}</span>
                            <div class="w-full max-w-[36px] bg-emerald-600 rounded-t-lg transition-all" style="height: {{ $pct }}%;"></div>
                            <span class="text-[9px] text-slate-500 text-center leading-tight">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Detailed Recipient Open/Unopen Table -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('admin.newsletter.campaigns.report', ['campaign' => $campaign, 'filter' => 'all']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $filter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">
                    সব ({{ $stats['sent'] + $stats['queued'] + $stats['failed'] }})
                </a>
                <a href="{{ route('admin.newsletter.campaigns.report', ['campaign' => $campaign, 'filter' => 'opened']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $filter === 'opened' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700' }}">
                    ওপেন করেছে ({{ $stats['uniqueOpens'] }})
                </a>
                <a href="{{ route('admin.newsletter.campaigns.report', ['campaign' => $campaign, 'filter' => 'unopened']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $filter === 'unopened' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-800' }}">
                    ওপেন করেনি ({{ $stats['unopened'] }})
                </a>
                <a href="{{ route('admin.newsletter.campaigns.report', ['campaign' => $campaign, 'filter' => 'failed']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $filter === 'failed' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700' }}">
                    ব্যর্থ ({{ $stats['failed'] }})
                </a>
            </div>
            <form method="get" class="flex gap-2">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input type="text" name="q" value="{{ $search }}" placeholder="নাম বা ইমেইল খুঁজুন..."
                       class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer">খুঁজুন</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="py-2.5 px-3 font-bold">সাবস্ক্রাইবার</th>
                        <th class="py-2.5 px-3 font-bold">ডেলিভারি স্ট্যাটাস</th>
                        <th class="py-2.5 px-3 font-bold">কয়বার ওপেন</th>
                        <th class="py-2.5 px-3 font-bold">প্রথম ওপেন (ঢাকা)</th>
                        <th class="py-2.5 px-3 font-bold">ওপেন টাইমস্ট্যাম্প লগ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recipients as $r)
                        <tr class="hover:bg-slate-50 align-top">
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-800">{{ $r->name ?: '-' }}</div>
                                <div class="text-slate-500">{{ $r->email }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold
                                    {{ $r->status === 'sent' ? 'bg-emerald-50 text-emerald-700' : ($r->status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $r->status }}
                                </span>
                                @if ($r->error)
                                    <div class="text-[10px] text-rose-600 mt-1 max-w-xs">{{ $r->error }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                @if ($r->open_count > 0)
                                    <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full font-extrabold">{{ $r->open_count }} বার</span>
                                @else
                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 rounded-full font-bold">খোলেনি</span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-slate-600">
                                {{ $r->first_opened_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') ?? '-' }}
                            </td>
                            <td class="py-3 px-3">
                                @if ($r->opens->isNotEmpty())
                                    <div class="flex flex-wrap gap-1 max-w-md">
                                        @foreach ($r->opens->take(8) as $o)
                                            <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px]">
                                                {{ $o->opened_at?->timezone('Asia/Dhaka')->format('d M, h:i:s A') }}
                                            </span>
                                        @endforeach
                                        @if ($r->opens->count() > 8)
                                            <span class="text-[10px] text-slate-500 font-bold">+{{ $r->opens->count() - 8 }} আরও</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-slate-400">কোনো প্রাপক পাওয়া যায়নি।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $recipients->links() }}
    </div>
</div>
@endsection

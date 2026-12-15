@extends('layouts.admin')

@section('title', 'নিউজলেটার ড্যাশবোর্ড')
@section('page_title', 'নিউজলেটার ক্যাম্পেইন ড্যাশবোর্ড')

@section('content')
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6">

    <!-- Quick Summary KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">মোট সক্রিয় সাবস্ক্রাইবার</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['subscribers'] ?? 0 }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">কন্টাক্ট লিস্ট</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['lists'] ?? 0 }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[11px] font-bold text-slate-500">মোট পাঠানো ইমেইল</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['total_sent'] ?? 0 }}</div>
        </div>
        <a href="{{ route('admin.newsletter.automation.index') }}" class="block bg-white rounded-2xl border border-slate-200 hover:border-emerald-400 p-4 transition">
            <div class="text-[11px] font-bold text-slate-500">🤖 দৈনিক গাইড অটোমেশন</div>
            <div class="text-sm font-extrabold mt-1 {{ !empty($stats['blog_enabled']) ? 'text-emerald-700' : 'text-amber-600' }}">
                {{ !empty($stats['blog_enabled']) ? 'চালু (' . ($stats['blog_mode'] === 'daily_once' ? 'প্রতিদিন ' . $stats['blog_time'] : 'Instant') . ')' : 'বন্ধ আছে — সেট করুন →' }}
            </div>
        </a>
    </div>

    <!-- Last Tick / Cron Status -->
    <div class="p-4 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs {{ $tickHealthy ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
        <div>
            <strong>শেষ tick চলেছে:</strong>
            @if ($lastTickAt)
                <span>{{ $lastTickAt->timezone('Asia/Dhaka')->format('d M Y, h:i:s A') }} ({{ $lastTickAt->diffForHumans() }})</span>
            @else
                <span>এখনো কোনো tick চলেনি</span>
            @endif
            @if (!$tickHealthy)
                <div class="text-[11px] mt-1">সতর্কতা: ৫ মিনিটের বেশি সময় ধরে tick চলেনি। প্রতি মিনিটে cron সেট করুন: <code>{{ $cronUrl }}</code></div>
            @endif
        </div>
        <a href="{{ route('admin.newsletter.campaigns.create') }}" class="px-4 py-2 bg-slate-900 text-white rounded-xl font-bold shrink-0">
            + নতুন ক্যাম্পেইন
        </a>
    </div>

    <!-- Analytics Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-extrabold text-slate-900 m-0">ক্যাম্পেইন অ্যানালিটিক্স</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                        <th class="py-2.5 px-3 font-bold">Title</th>
                        <th class="py-2.5 px-3 font-bold">Status</th>
                        <th class="py-2.5 px-3 font-bold">Total</th>
                        <th class="py-2.5 px-3 font-bold">Sent</th>
                        <th class="py-2.5 px-3 font-bold">Queued</th>
                        <th class="py-2.5 px-3 font-bold">Failed</th>
                        <th class="py-2.5 px-3 font-bold">Opened</th>
                        <th class="py-2.5 px-3 font-bold">Unopened</th>
                        <th class="py-2.5 px-3 font-bold">Open Rate</th>
                        <th class="py-2.5 px-3 font-bold">Start Time</th>
                        <th class="py-2.5 px-3 font-bold text-right">রিপোর্ট</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($campaigns as $c)
                        @php
                            $total = $c->sent_count + $c->queued_count + $c->failed_count;
                            $unopened = max(0, $c->sent_count - $c->opened_count);
                            $openRate = $c->sent_count > 0 ? round(($c->opened_count / $c->sent_count) * 100, 2) : 0;
                            $dashStatus = match ($c->status) {
                                'scheduled' => 'Queued',
                                'running' => 'Running',
                                'completed' => 'Completed',
                                default => ucfirst($c->status),
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-3 font-bold text-slate-800">
                                <a href="{{ route('admin.newsletter.campaigns.report', $c) }}" class="hover:text-emerald-600">{{ $c->title }}</a>
                            </td>
                            <td class="py-3 px-3 font-bold">{{ $dashStatus }}</td>
                            <td class="py-3 px-3">{{ $total }}</td>
                            <td class="py-3 px-3 text-emerald-700 font-bold">{{ $c->sent_count }}</td>
                            <td class="py-3 px-3 text-amber-700">{{ $c->queued_count }}</td>
                            <td class="py-3 px-3 text-rose-700">{{ $c->failed_count }}</td>
                            <td class="py-3 px-3 font-bold text-emerald-700">{{ $c->opened_count }}</td>
                            <td class="py-3 px-3 font-bold text-amber-700">{{ $unopened }}</td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-800">{{ number_format($openRate, 2) }}%</div>
                                <div class="w-20 h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1">
                                    <div class="h-1.5 bg-emerald-600 rounded-full" style="width: {{ min(100, $openRate) }}%;"></div>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-slate-500">{{ $c->started_at?->timezone('Asia/Dhaka')->format('d M, h:i A') ?? '-' }}</td>
                            <td class="py-3 px-3 text-right">
                                <a href="{{ route('admin.newsletter.campaigns.report', $c) }}"
                                   class="inline-block px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg font-bold">
                                    রিপোর্ট
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="py-8 text-center text-slate-400">কোনো সক্রিয় বা সম্পন্ন ক্যাম্পেইন নেই।</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $campaigns->links() }}

        <p class="text-[11px] text-slate-500 pt-2 border-t border-slate-100 m-0">
            নোট: ওপেন রেট একটি আনুমানিক হিসাব মাত্র। Apple Mail-সহ কিছু ইমেইল ক্লায়েন্ট ছবি স্বয়ংক্রিয়ভাবে প্রি-লোড করে, আবার অনেকেই ছবি ব্লক করে রাখেন।
        </p>
    </div>
</div>
@endsection

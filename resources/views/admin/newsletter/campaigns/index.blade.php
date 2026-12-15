@extends('layouts.admin')

@section('title', 'নিউজলেটার — ক্যাম্পেইনসমূহ')
@section('page_title', 'নিউজলেটার ক্যাম্পেইন')

@section('content')
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6">
    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('admin.newsletter.campaigns.index', ['status' => 'all', 'type' => $type ?? 'all']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $tab === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">All</a>
                <a href="{{ route('admin.newsletter.campaigns.index', ['status' => 'published', 'type' => $type ?? 'all']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $tab === 'published' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-700' }}">Published</a>
                <a href="{{ route('admin.newsletter.campaigns.index', ['status' => 'draft', 'type' => $type ?? 'all']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ $tab === 'draft' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-700' }}">Draft</a>
                <span class="text-slate-300">|</span>
                <a href="{{ route('admin.newsletter.campaigns.index', ['status' => $tab, 'type' => 'manual']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ ($type ?? 'all') === 'manual' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700' }}">Manual</a>
                <a href="{{ route('admin.newsletter.campaigns.index', ['status' => $tab, 'type' => 'blog']) }}"
                   class="px-3 py-1.5 rounded-xl font-bold {{ ($type ?? 'all') === 'blog' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-700' }}">🤖 Blog Auto</a>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="get" class="flex flex-wrap gap-2">
                    <input type="hidden" name="status" value="{{ $tab }}">
                    <input type="month" name="month" value="{{ $month }}" class="rounded-xl border border-slate-300 px-2.5 py-1.5 text-xs">
                    <input type="text" name="q" value="{{ $search }}" placeholder="ক্যাম্পেইন খুঁজুন..." class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer">ফিল্টার</button>
                </form>
                <a href="{{ route('admin.newsletter.campaigns.create') }}"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold">
                    + নতুন ক্যাম্পেইন
                </a>
            </div>
        </div>

        <form method="post" action="{{ route('admin.newsletter.campaigns.bulk') }}">
            @csrf
            <div class="flex items-center gap-2 mb-3">
                <select name="action" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                    <option value="copy">কপি করুন</option>
                    <option value="cancel">বাতিল করুন</option>
                    <option value="delete_draft">Draft মুছুন</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer">Apply</button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="py-2.5 px-2"><input type="checkbox" onclick="document.querySelectorAll('.nl-c-cb').forEach(c=>c.checked=this.checked)"></th>
                            <th class="py-2.5 px-3 font-bold">Title</th>
                            <th class="py-2.5 px-3 font-bold">Date</th>
                            <th class="py-2.5 px-3 font-bold">Status</th>
                            <th class="py-2.5 px-3 font-bold">Open Rate</th>
                            <th class="py-2.5 px-3 font-bold">Unique Opens</th>
                            <th class="py-2.5 px-3 font-bold">Start Time</th>
                            <th class="py-2.5 px-3 font-bold text-right">রিপোর্ট</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($campaigns as $c)
                            @php
                                $statusLabel = match ($c->status) {
                                    'draft' => 'Draft',
                                    'scheduled' => 'Scheduled',
                                    'running' => 'Sending',
                                    'paused' => 'Paused',
                                    'completed' => 'Sent',
                                    'cancelled' => 'Cancelled',
                                    default => $c->status,
                                };
                                $openRate = $c->sent_count > 0 ? round(($c->unique_opens_count / $c->sent_count) * 100, 2) : 0;
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-2"><input type="checkbox" name="ids[]" value="{{ $c->id }}" class="nl-c-cb"></td>
                                <td class="py-3 px-3 font-bold text-slate-800">
                                    <a href="{{ route('admin.newsletter.campaigns.edit', $c) }}" class="hover:text-emerald-600">{{ $c->title }}</a>
                                    @if ($c->type === 'blog')
                                        <span class="ml-1 px-1.5 py-0.5 bg-indigo-50 text-indigo-700 rounded text-[10px]">Blog</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-slate-500">{{ $c->created_at?->timezone('Asia/Dhaka')->format('d M Y') }}</td>
                                <td class="py-3 px-3"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">{{ $statusLabel }}</span></td>
                                <td class="py-3 px-3 font-bold">{{ number_format($openRate, 2) }}%</td>
                                <td class="py-3 px-3">{{ $c->unique_opens_count }}</td>
                                <td class="py-3 px-3 text-slate-500">{{ $c->started_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') ?? '-' }}</td>
                                <td class="py-3 px-3 text-right">
                                    <a href="{{ route('admin.newsletter.campaigns.report', $c) }}"
                                       class="inline-block px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg font-bold">
                                        রিপোর্ট
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-slate-400">কোনো ক্যাম্পেইন নেই।</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        {{ $campaigns->links() }}
    </div>
</div>
@endsection

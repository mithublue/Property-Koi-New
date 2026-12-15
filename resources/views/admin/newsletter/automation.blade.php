@extends('layouts.admin')

@section('title', 'নিউজলেটার — দৈনিক গাইড অটোমেশন')
@section('page_title', 'দৈনিক প্রপার্টি গাইড অটোমেশন')

@section('content')
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6">

    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold">
            @foreach ($errors->all() as $e) <div>• {{ $e }}</div> @endforeach
        </div>
    @endif

    <!-- Status Banner + Run Now -->
    <div class="p-5 rounded-3xl border {{ !empty($nl['blog_enabled']) ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }} flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="text-lg">🤖</span>
                <h2 class="text-sm font-extrabold text-slate-900 m-0">
                    দৈনিক গাইড নিউজলেটার অটোমেশন:
                    <span class="{{ !empty($nl['blog_enabled']) ? 'text-emerald-700' : 'text-amber-700' }}">
                        {{ !empty($nl['blog_enabled']) ? 'চালু আছে (Active)' : 'বন্ধ আছে (Inactive)' }}
                    </span>
                </h2>
            </div>
            <p class="text-xs text-slate-600 m-0">
                প্রতিদিন নতুন প্রপার্টি গাইড পাবলিশ হলে সেটি সম্পূর্ণ HTML বডি হিসেবে অটোমেটিক নিউজলেটার ক্যাম্পেইন হয়ে নির্বাচিত কন্টাক্ট লিস্টের প্রত্যেক সাবস্ক্রাইবারের কাছে ইন্ডিভিজুয়াল ইমেইল হিসেবে যাবে।
            </p>
            @if ($latestPublishedGuide)
                <p class="text-[11px] text-slate-500 m-0">
                    সর্বশেষ প্রকাশিত গাইড: <strong>{{ $latestPublishedGuide->title }}</strong>
                    ({{ $latestPublishedGuide->created_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') }})
                </p>
            @endif
        </div>
        <form method="post" action="{{ route('admin.newsletter.automation.run-now') }}" class="shrink-0">
            @csrf
            <button type="submit"
                    class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs rounded-xl cursor-pointer transition">
                ▶ এখনই রান করুন (Latest Guide)
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Automation Settings Form -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-extrabold text-slate-900 m-0">অটোমেশন কনফিগারেশন</h3>

            <form method="post" action="{{ route('admin.newsletter.automation.update') }}" class="space-y-4">
                @csrf

                <label class="flex items-start gap-2.5 p-3 bg-slate-50 rounded-2xl border border-slate-200 cursor-pointer">
                    <input type="checkbox" name="blog_enabled" value="1"
                           {{ old('blog_enabled', !empty($nl['blog_enabled'])) ? 'checked' : '' }} class="mt-0.5">
                    <div>
                        <span class="text-xs font-bold text-slate-900 block">অটোমেশন চালু করুন</span>
                        <span class="text-[11px] text-slate-500">চালু করার সময় আগের পুরোনো গাইডগুলো skipped হিসেবে মার্ক হবে।</span>
                    </div>
                </label>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">কখন রান করবে?</label>
                    @php $mode = old('blog_send_mode', $nl['blog_send_mode'] ?? 'daily_once'); @endphp
                    <select name="blog_send_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                        <option value="daily_once" {{ $mode === 'daily_once' ? 'selected' : '' }}>প্রতিদিন একবার (সেদিনের লেটেস্ট গাইড)</option>
                        <option value="instant" {{ $mode === 'instant' ? 'selected' : '' }}>গাইড পাবলিশ হওয়ার সাথে সাথে</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">দৈনিক রান করার সময় (ঢাকার সময়)</label>
                    <input type="time" name="blog_daily_time"
                           value="{{ old('blog_daily_time', $nl['blog_daily_time'] ?? '10:00') }}"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                    <p class="text-[11px] text-slate-500 mt-1 mb-0">প্রতিদিন প্রপার্টি গাইড তৈরি হওয়ার পরের সময় দিন (যেমন 10:00 বা 11:00)।</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইমেইল বডি ফরম্যাট</label>
                    @php $contentMode = old('blog_content', $nl['blog_content'] ?? 'full'); @endphp
                    <select name="blog_content" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                        <option value="full" {{ $contentMode === 'full' ? 'selected' : '' }}>সম্পূর্ণ গাইড ব্লগ (Full HTML Body)</option>
                        <option value="excerpt" {{ $contentMode === 'excerpt' ? 'selected' : '' }}>সারাংশ + "পুরো গাইড পড়ুন" বাটন</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ইমেইল Subject Prefix (ঐচ্ছিক)</label>
                    <input type="text" name="blog_subject_prefix"
                           value="{{ old('blog_subject_prefix', $nl['blog_subject_prefix'] ?? '') }}"
                           placeholder="যেমন: [PropertyKoi গাইড]"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">টার্গেট কন্টাক্ট লিস্ট (যাদের কাছে যাবে) *</label>
                    @if ($lists->isEmpty())
                        <div class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
                            কোনো কন্টাক্ট লিস্ট নেই। আগে <a href="{{ route('admin.newsletter.lists.index') }}" class="underline font-bold">কন্টাক্ট লিস্ট তৈরি করুন</a>।
                        </div>
                    @else
                        <div class="space-y-1.5 max-h-48 overflow-y-auto p-2 bg-slate-50 rounded-xl border border-slate-200">
                            @foreach ($lists as $list)
                                <label class="flex items-center justify-between gap-2 px-2.5 py-1.5 bg-white rounded-lg border border-slate-100 text-xs cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="blog_lists[]" value="{{ $list->id }}"
                                               {{ in_array($list->id, old('blog_lists', $nl['blog_lists'] ?? []), true) ? 'checked' : '' }}>
                                        <span class="font-bold text-slate-800">{{ $list->name }}</span>
                                    </span>
                                    <span class="text-[11px] text-emerald-700 font-bold">{{ $list->audience_count }} জন</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-xl cursor-pointer transition">
                    💾 অটোমেশন সেটিংস সেভ করুন
                </button>
            </form>

            <div class="pt-3 border-t border-slate-100 text-[11px] text-slate-500 space-y-1">
                <div class="font-bold text-slate-700">Cron URL (প্রতি মিনিটে কল করুন):</div>
                <code class="block p-2 bg-slate-100 rounded-lg break-all select-all">{{ $cronUrl }}</code>
            </div>
        </div>

        <!-- Dispatch History -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h3 class="text-sm font-extrabold text-slate-900 m-0">গাইড অটো-ডিসপ্যাচ হিস্ট্রি</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="py-2.5 px-3 font-bold">গাইড</th>
                            <th class="py-2.5 px-3 font-bold">ক্যাম্পেইন</th>
                            <th class="py-2.5 px-3 font-bold">স্ট্যাটাস</th>
                            <th class="py-2.5 px-3 font-bold">কারণ</th>
                            <th class="py-2.5 px-3 font-bold">সময়</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($dispatches as $d)
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-3 font-bold text-slate-800">
                                    {{ $d->guide?->title ?? $d->slug }}
                                </td>
                                <td class="py-2.5 px-3">
                                    @if ($d->campaign)
                                        <a href="{{ route('admin.newsletter.campaigns.edit', $d->campaign) }}"
                                           class="text-emerald-700 font-bold hover:underline">
                                            #{{ $d->campaign->id }} ({{ $d->campaign->status }})
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold
                                        {{ $d->result === 'sent' ? 'bg-emerald-50 text-emerald-700' : ($d->result === 'held' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ $d->result }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-slate-500">{{ $d->reason }}</td>
                                <td class="py-2.5 px-3 text-slate-500">{{ $d->created_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">এখনো কোনো ডিসপ্যাচ রেকর্ড নেই।</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $dispatches->links() }}
        </div>
    </div>
</div>
@endsection

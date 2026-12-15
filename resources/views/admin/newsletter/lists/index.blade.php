@extends('layouts.admin')

@section('title', 'নিউজলেটার — কন্টাক্ট লিস্ট')
@section('page_title', 'কন্টাক্ট লিস্টসমূহ')

@section('content')
<div class="w-full max-w-6xl mx-auto p-4 sm:p-6 space-y-6">

    @if (session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Create New List -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900 m-0">নতুন কন্টাক্ট লিস্ট</h2>
            <form method="post" action="{{ route('admin.newsletter.lists.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">লিস্টের নাম *</label>
                    <input type="text" name="name" required placeholder="যেমন: ব্লগ সাবস্ক্রাইবার"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">কাস্টম সাবস্ক্রিপশন বার্তা (ঐচ্ছিক)</label>
                    <textarea name="subscription_message" rows="3"
                              placeholder="ফর্ম সাবমিট করার পর এই লিস্টের জন্য আলাদা বার্তা দেখাতে চাইলে লিখুন"
                              class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl cursor-pointer transition">
                    + লিস্ট তৈরি করুন
                </button>
            </form>
        </div>

        <!-- Lists Table -->
        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-base font-extrabold text-slate-900 m-0">সব কন্টাক্ট লিস্ট</h2>
                <form method="get" class="flex gap-2">
                    <input type="text" name="q" value="{{ $search }}" placeholder="লিস্ট খুঁজুন..."
                           class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="px-3 py-1.5 bg-slate-800 text-white rounded-xl text-xs font-bold cursor-pointer">খুঁজুন</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="py-2.5 px-3 font-bold">নাম</th>
                            <th class="py-2.5 px-3 font-bold">Audience Count</th>
                            <th class="py-2.5 px-3 font-bold">তৈরির তারিখ</th>
                            <th class="py-2.5 px-3 font-bold text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($lists as $list)
                            <tr class="hover:bg-slate-50">
                                <td class="py-3 px-3 font-bold text-slate-800">
                                    <a href="{{ route('admin.newsletter.lists.edit', $list) }}" class="hover:text-emerald-600">
                                        {{ $list->name }}
                                    </a>
                                    @if (in_array($list->id, $blogListIds ?? [], true))
                                        <span class="ml-1.5 px-2 py-0.5 bg-teal-50 text-teal-700 border border-teal-200 rounded-full text-[10px] font-bold">🤖 Daily Guide</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-full font-bold">
                                        {{ $list->audience_count }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-slate-500">
                                    {{ $list->created_at?->timezone('Asia/Dhaka')->format('d M Y') }}
                                </td>
                                <td class="py-3 px-3 text-right space-x-2">
                                    <a href="{{ route('admin.newsletter.lists.edit', $list) }}"
                                       class="inline-block px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-bold">
                                        ম্যানেজ
                                    </a>
                                    <form method="post" action="{{ route('admin.newsletter.lists.destroy', $list) }}" class="inline"
                                          onsubmit="return confirm('এই লিস্টটি মুছে ফেলতে চান?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg font-bold cursor-pointer">
                                            মুছুন
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400">কোনো কন্টাক্ট লিস্ট পাওয়া যায়নি।</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $lists->links() }}
        </div>
    </div>
</div>
@endsection

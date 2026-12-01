@extends('layouts.admin')

@section('title', $market['name']['bn'] . ' লিস্টিং')
@section('page_title', $market['flag'] . ' ' . $market['name']['bn'] . ' লিস্টিং (International)')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <span class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $isLive ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
            {{ $isLive ? '🟢 মার্কেট লাইভ (পাবলিক)' : '🟡 মার্কেট লাইভ নয় — শুধু অ্যাডমিন প্রিভিউ' }}
        </span>
        <a href="{{ \App\Services\InternationalSeoService::localizedUrl($market['slug']) }}" target="_blank" class="text-xs font-semibold text-indigo-700 hover:underline">পাবলিক পেজ দেখুন ↗</a>
        <a href="{{ route('admin.international.markets') }}" class="text-xs font-semibold text-slate-600 hover:underline">⚙️ মার্কেট সেটিংস</a>

        <form method="GET" class="flex items-center gap-2 ml-auto text-xs">
            <input type="hidden" name="country" value="{{ $country }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="শিরোনাম বা কোড..." class="px-3 py-2 border border-slate-300 rounded-xl">
            <select name="status" class="px-3 py-2 border border-slate-300 rounded-xl">
                <option value="">সব স্ট্যাটাস</option>
                @foreach(['live' => 'লাইভ', 'draft' => 'ড্রাফট', 'sold' => 'বিক্রি হয়েছে'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="px-3 py-2 rounded-xl bg-slate-900 text-white font-bold">খুঁজুন</button>
        </form>
        <a href="{{ route('admin.international.create', ['country' => $country]) }}" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">➕ নতুন লিস্টিং</a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs text-slate-600">
                <tr>
                    <th class="text-left p-3">লিস্টিং</th>
                    <th class="text-left p-3">শহর</th>
                    <th class="text-left p-3">রুম / সাইজ</th>
                    <th class="text-left p-3">দাম</th>
                    <th class="text-left p-3">ব্যাজ</th>
                    <th class="text-left p-3">স্ট্যাটাস</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($properties as $property)
                    @php $detail = $property->internationalDetail; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="p-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $property->cover_url }}" alt="" class="w-14 h-10 rounded-lg object-cover bg-slate-100">
                                <div>
                                    <p class="font-bold text-slate-900 line-clamp-1">{{ $property->title }}</p>
                                    <p class="text-[11px] text-slate-500">#{{ $property->property_code }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="p-3 text-xs">{{ $detail?->district ? $detail->district . ', ' : '' }}{{ $detail?->city }}</td>
                        <td class="p-3 text-xs">{{ $detail?->room_format }} {{ $detail?->size_net_sqm ? '· ' . $detail->size_net_sqm . ' m²' : '' }}</td>
                        <td class="p-3 font-bold">{{ $property->formatted_price }}</td>
                        <td class="p-3 text-xs space-x-1">
                            @if($detail?->citizenship_eligible)<span title="নাগরিকত্ব যোগ্য">🛂</span>@endif
                            @if($detail?->has_installment)<span title="কিস্তি">💳</span>@endif
                            @if($detail?->documents_seen)<span title="কাগজ দেখা হয়েছে">📄</span>@endif
                        </td>
                        <td class="p-3">
                            <span class="px-2 py-1 rounded-lg text-[11px] font-bold {{ $property->status === 'live' ? 'bg-emerald-100 text-emerald-800' : ($property->status === 'sold' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800') }}">{{ $property->status }}</span>
                        </td>
                        <td class="p-3 text-right whitespace-nowrap">
                            <a href="{{ $property->publicUrl() }}" target="_blank" class="text-xs text-indigo-700 hover:underline mr-2">দেখুন</a>
                            <a href="{{ route('admin.international.edit', $property) }}" class="text-xs font-bold text-rose-700 hover:underline">এডিট</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-8 text-center text-slate-500">এখনো কোনো লিস্টিং নেই। <a href="{{ route('admin.international.create', ['country' => $country]) }}" class="text-rose-700 font-bold">প্রথম লিস্টিং যোগ করুন →</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $properties->links() }}
</div>
@endsection

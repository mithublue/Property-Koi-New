@extends('layouts.admin')

@php
    $isNew = !$property->exists;
    $isTurkey = $market['code'] === 'TR';
    $field = 'w-full px-3 py-2.5 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-rose-500 focus:outline-none';
    $label = 'block text-xs font-semibold text-slate-700 mb-1';
    $amenitiesText = implode(', ', $detail->amenities ?? []);
    $nearbyText = collect($detail->nearby ?? [])->map(fn ($n) => ($n['label'] ?? '') . (isset($n['minutes']) ? ' | ' . $n['minutes'] : ''))->implode("\n");
@endphp

@section('title', $isNew ? 'নতুন ' . $market['name']['bn'] . ' লিস্টিং' : 'এডিট: ' . $property->title)
@section('page_title', $market['flag'] . ' ' . ($isNew ? 'নতুন ' . $market['name']['bn'] . ' লিস্টিং' : 'লিস্টিং এডিট #' . $property->property_code))

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $isNew ? route('admin.international.store') : route('admin.international.update', $property) }}"
      class="max-w-5xl mx-auto space-y-5">
    @csrf
    @unless($isNew) @method('PUT') @endunless
    <input type="hidden" name="country" value="{{ $market['code'] }}">

    @if(session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">{{ session('success') }}
            @unless($isNew) · <a href="{{ $property->publicUrl() }}" target="_blank" class="underline">পাবলিক পেজ দেখুন ↗</a>@endunless
        </div>
    @endif
    @if($errors->any())
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
            <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs">
        ⚠️ আন্তর্জাতিক লিস্টিংয়ে কখনো "Verified" লিখবেন না। দাম মূল মুদ্রায় দিন ({{ $market['currency'] }}) — টাকায় আনুমানিক হিসাব সাইট নিজে দেখাবে।
        আইনি সংখ্যা (যেমন নাগরিকত্বের সীমা) টাইটেল/বিবরণে না লিখে "মার্কেট, রেট ও আইনি তথ্য" পেজে রাখুন।
    </div>

    {{-- 1. Basics --}}
    <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">১. মৌলিক তথ্য</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="{{ $label }}">শিরোনাম (Title) *</label>
                <input name="title" required value="{{ old('title', $property->title) }}" placeholder="যেমন: Sea View 2+1 Apartment in Beylikdüzü, Istanbul" class="{{ $field }}">
                <p class="text-[11px] text-slate-500 mt-1">টিপ: রুম ফরম্যাট + এলাকা + শহর রাখুন — সার্চে ভালো আসে।</p>
            </div>
            <div>
                <label class="{{ $label }}">স্ট্যাটাস *</label>
                <select name="status" class="{{ $field }}">
                    @foreach(['draft' => 'ড্রাফট (লুকানো)', 'live' => 'লাইভ', 'sold' => 'বিক্রি হয়েছে'] as $value => $text)
                        <option value="{{ $value }}" @selected(old('status', $property->status ?: 'draft') === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">ধরন *</label>
                <select name="listing_kind" class="{{ $field }}">
                    @foreach(['apartment' => 'অ্যাপার্টমেন্ট', 'villa' => 'ভিলা', 'penthouse' => 'পেন্টহাউস', 'commercial' => 'কমার্শিয়াল', 'project' => 'প্রজেক্ট (একাধিক ইউনিট)'] as $value => $text)
                        <option value="{{ $value }}" @selected(old('listing_kind', $detail->listing_kind) === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">শহর *</label>
                <select name="city" required class="{{ $field }}">
                    @foreach($market['cities'] ?? [] as $slug => $names)
                        <option value="{{ $names['en'] }}" @selected(old('city', $detail->city) === $names['en'])>{{ $names['bn'] }} ({{ $names['en'] }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">এলাকা / District</label>
                <input name="district" value="{{ old('district', $detail->district) }}" placeholder="যেমন: Beylikdüzü, Başakşehir" class="{{ $field }}">
            </div>
            @if($isTurkey)
                <div>
                    <label class="{{ $label }}">ইস্তাম্বুলের সাইড</label>
                    <select name="city_side" class="{{ $field }}">
                        <option value="">প্রযোজ্য নয়</option>
                        <option value="european" @selected(old('city_side', $detail->city_side) === 'european')>ইউরোপিয়ান সাইড</option>
                        <option value="asian" @selected(old('city_side', $detail->city_side) === 'asian')>এশিয়ান সাইড</option>
                    </select>
                </div>
            @endif
            <div class="md:col-span-3">
                <label class="{{ $label }}">বিবরণ</label>
                <textarea name="description" rows="5" class="{{ $field }}" placeholder="লোকেশনের সুবিধা, প্রজেক্টের বৈশিষ্ট্য, ভাড়া আয়ের সম্ভাবনা...">{{ old('description', $property->description) }}</textarea>
            </div>
        </div>
    </section>

    {{-- 2. Price & size --}}
    <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">২. দাম, রুম ও সাইজ</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <label class="{{ $label }}">দাম *</label>
                <input name="price" type="number" step="1" min="0" required value="{{ old('price', $detail->price ? (int) $detail->price : '') }}" class="{{ $field }}">
            </div>
            <div>
                <label class="{{ $label }}">মুদ্রা</label>
                <select name="currency" class="{{ $field }}">
                    @foreach($market['display_currencies'] as $currency)
                        <option value="{{ $currency }}" @selected(old('currency', $property->currency ?: $market['currency']) === $currency)>{{ $currency }}</option>
                    @endforeach
                </select>
            </div>
            <label class="col-span-2 flex items-center gap-2 text-sm mt-5">
                <input type="checkbox" name="price_is_starting_from" value="1" @checked(old('price_is_starting_from', $detail->price_is_starting_from)) class="w-4 h-4 accent-rose-600">
                "শুরু" দাম (প্রজেক্টের সবচেয়ে কম দামের ইউনিট)
            </label>
            @if($isTurkey)
                <div>
                    <label class="{{ $label }}">রুম ফরম্যাট</label>
                    <select name="room_format" class="{{ $field }}">
                        <option value="">—</option>
                        @foreach(\App\Models\PropertyInternationalDetail::TURKEY_ROOM_FORMATS as $format)
                            <option value="{{ $format }}" @selected(old('room_format', $detail->room_format) === $format)>{{ $format }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label class="{{ $label }}">বেডরুম</label>
                    <input name="bedrooms" type="number" min="0" value="{{ old('bedrooms', $detail->bedrooms) }}" class="{{ $field }}">
                </div>
            @endif
            <div>
                <label class="{{ $label }}">বাথরুম</label>
                <input name="bathrooms" type="number" min="0" value="{{ old('bathrooms', $detail->bathrooms) }}" class="{{ $field }}">
            </div>
            @if($market['area_unit'] === 'sqm')
                <div>
                    <label class="{{ $label }}">নেট সাইজ (m²)</label>
                    <input name="size_net_sqm" type="number" step="0.1" min="0" value="{{ old('size_net_sqm', $detail->size_net_sqm) }}" class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}">গ্রস সাইজ (m²)</label>
                    <input name="size_gross_sqm" type="number" step="0.1" min="0" value="{{ old('size_gross_sqm', $detail->size_gross_sqm) }}" class="{{ $field }}">
                </div>
            @else
                <div>
                    <label class="{{ $label }}">সাইজ (sqft)</label>
                    <input name="size_sqft" type="number" step="1" min="0" value="{{ old('size_sqft', $detail->size_sqft) }}" class="{{ $field }}">
                </div>
            @endif
            <div>
                <label class="{{ $label }}">ফ্লোর</label>
                <input name="floor_number" type="number" value="{{ old('floor_number', $detail->floor_number) }}" class="{{ $field }}">
            </div>
            <div>
                <label class="{{ $label }}">মোট ফ্লোর</label>
                <input name="total_floors" type="number" min="0" value="{{ old('total_floors', $detail->total_floors) }}" class="{{ $field }}">
            </div>
        </div>
    </section>

    {{-- 3. Status, legal, payment --}}
    <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">৩. অবস্থা, আইনি ও পেমেন্ট</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <label class="{{ $label }}">নির্মাণ অবস্থা *</label>
                <select name="completion_status" class="{{ $field }}">
                    @foreach(['ready' => 'রেডি', 'under_construction' => 'নির্মাণাধীন', 'off_plan' => 'অফ-প্ল্যান'] as $value => $text)
                        <option value="{{ $value }}" @selected(old('completion_status', $detail->completion_status) === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $label }}">হস্তান্তরের তারিখ</label>
                <input name="completion_date" type="date" value="{{ old('completion_date', optional($detail->completion_date)->format('Y-m-d')) }}" class="{{ $field }}">
            </div>
            @if($isTurkey)
                <div>
                    <label class="{{ $label }}">টাপু (দলিল)</label>
                    <select name="title_deed_status" class="{{ $field }}">
                        <option value="">জানা নেই</option>
                        <option value="ready" @selected(old('title_deed_status', $detail->title_deed_status) === 'ready')>রেডি</option>
                        <option value="pending" @selected(old('title_deed_status', $detail->title_deed_status) === 'pending')>প্রক্রিয়াধীন</option>
                    </select>
                </div>
            @else
                <div>
                    <label class="{{ $label }}">মালিকানা</label>
                    <select name="tenure" class="{{ $field }}">
                        <option value="">—</option>
                        <option value="freehold" @selected(old('tenure', $detail->tenure) === 'freehold')>Freehold</option>
                        <option value="leasehold" @selected(old('tenure', $detail->tenure) === 'leasehold')>Leasehold</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">লিজ (বছর)</label>
                    <input name="lease_years" type="number" min="1" value="{{ old('lease_years', $detail->lease_years) }}" class="{{ $field }}">
                </div>
            @endif
            <div>
                <label class="{{ $label }}">ফার্নিশিং</label>
                <select name="furnishing" class="{{ $field }}">
                    <option value="">—</option>
                    @foreach(['full' => 'সম্পূর্ণ', 'partial' => 'আংশিক', 'none' => 'ফার্নিচার ছাড়া'] as $value => $text)
                        <option value="{{ $value }}" @selected(old('furnishing', $detail->furnishing) === $value)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
            @foreach([
                'citizenship_eligible' => ['🛂 নাগরিকত্ব যোগ্য', 'দাম বর্তমান সীমা পূরণ করলে টিক দিন (সীমা: মার্কেট সেটিংস দেখুন)'],
                'residence_permit_eligible' => ['🏠 রেসিডেন্স পারমিট যোগ্য', 'নিয়ম ডেভেলপার/আইনজীবী থেকে নিশ্চিত হয়ে টিক দিন'],
                'has_installment' => ['💳 কিস্তি সুবিধা আছে', ''],
                'video_tour_available' => ['🎥 লাইভ ভিডিও ট্যুর সম্ভব', ''],
            ] as $name => [$text, $hint])
                <label class="flex items-start gap-2 p-3 rounded-xl border border-slate-200 hover:bg-slate-50">
                    <input type="hidden" name="{{ $name }}" value="0">
                    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $detail->{$name})) class="w-4 h-4 mt-0.5 accent-rose-600">
                    <span><span class="font-semibold">{{ $text }}</span>@if($hint)<br><span class="text-[11px] text-slate-500">{{ $hint }}</span>@endif</span>
                </label>
            @endforeach
        </div>
        <div>
            <label class="{{ $label }}">কিস্তির বিবরণ</label>
            <input name="installment_note" value="{{ old('installment_note', $detail->installment_note) }}" placeholder="যেমন: ৪০% ডাউন পেমেন্ট, বাকি ২৪ মাসে, সুদ ছাড়া" class="{{ $field }}">
        </div>
    </section>

    {{-- 4. Partner & trust --}}
    <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">৪. পার্টনার ও বিশ্বাসযোগ্যতা</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="{{ $label }}">পার্টনারের নাম (ইন্টারনাল)</label>
                <input name="partner_name" value="{{ old('partner_name', $detail->partner_name) }}" class="{{ $field }}">
            </div>
            <div>
                <label class="{{ $label }}">পার্টনারের ধরন</label>
                <select name="partner_type" class="{{ $field }}">
                    <option value="">—</option>
                    <option value="developer" @selected(old('partner_type', $detail->partner_type) === 'developer')>ডেভেলপার</option>
                    <option value="agent" @selected(old('partner_type', $detail->partner_type) === 'agent')>এজেন্ট</option>
                </select>
            </div>
            <label class="flex items-start gap-2 p-3 rounded-xl border border-slate-200 text-sm mt-5">
                <input type="hidden" name="documents_seen" value="0">
                <input type="checkbox" name="documents_seen" value="1" @checked(old('documents_seen', $detail->documents_seen)) class="w-4 h-4 mt-0.5 accent-rose-600">
                <span><span class="font-semibold">📄 কাগজ দেখা হয়েছে</span><br><span class="text-[11px] text-slate-500">শুধু নিজে টাপু/অনুমোদনের কপি দেখলে টিক দিন</span></span>
            </label>
        </div>
    </section>

    {{-- 5. Amenities, nearby, photos --}}
    <section class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">৫. সুবিধা, কাছাকাছি ও ছবি</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="{{ $label }}">সুবিধাসমূহ (কমা দিয়ে আলাদা)</label>
                <textarea name="amenities_text" rows="3" class="{{ $field }}" placeholder="Pool, Gym, 24/7 Security, Parking">{{ old('amenities_text', $amenitiesText) }}</textarea>
            </div>
            <div>
                <label class="{{ $label }}">কাছাকাছি (প্রতি লাইনে: জায়গা | মিনিট)</label>
                <textarea name="nearby_text" rows="3" class="{{ $field }}" placeholder="Metrobus | 5&#10;Istanbul Airport | 35&#10;Sea | 10">{{ old('nearby_text', $nearbyText) }}</textarea>
            </div>
        </div>

        @if(!$isNew && $property->media->count())
            <div>
                <p class="{{ $label }}">বর্তমান ছবি (কভার বেছে নিন / মুছুন)</p>
                <div class="grid grid-cols-3 md:grid-cols-6 gap-3">
                    @foreach($property->media->sortBy('sort_order') as $media)
                        <div class="rounded-xl border border-slate-200 overflow-hidden text-[11px]">
                            <img src="{{ \Illuminate\Support\Str::startsWith($media->file_path, ['http://', 'https://']) ? $media->file_path : asset($media->file_path) }}" alt="" class="w-full aspect-[4/3] object-cover">
                            <div class="p-1.5 space-y-1">
                                <label class="flex items-center gap-1"><input type="radio" name="cover_media_id" value="{{ $media->id }}" @checked($media->is_cover)> কভার</label>
                                <label class="flex items-center gap-1 text-red-600"><input type="checkbox" name="delete_media[]" value="{{ $media->id }}"> মুছুন</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
        <div>
            <label class="{{ $label }}">নতুন ছবি আপলোড (একাধিক, প্রথমটি কভার হবে যদি কভার না থাকে)</label>
            <input type="file" name="images[]" accept="image/*" multiple class="block w-full text-sm">
            <p class="text-[11px] text-slate-500 mt-1">ছবি WebP-তে রূপান্তর ও ওয়াটারমার্ক হবে (BD লিস্টিংয়ের মতোই)।</p>
        </div>
    </section>

    <div class="flex flex-wrap items-center gap-3 sticky bottom-0 bg-slate-50/95 backdrop-blur py-3">
        <button class="px-6 py-3 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm shadow-sm">💾 সংরক্ষণ</button>
        <a href="{{ route('admin.international.index', ['country' => $market['code']]) }}" class="px-4 py-3 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 bg-white">← তালিকা</a>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $property->is_featured)) class="w-4 h-4 accent-rose-600"> ⭐ ফিচার্ড
        </label>
    </div>
</form>

@unless($isNew)
    <form method="POST" action="{{ route('admin.international.destroy', $property) }}" class="max-w-5xl mx-auto mt-4 text-right"
          onsubmit="return confirm('এই লিস্টিং স্থায়ীভাবে মুছে ফেলবেন?')">
        @csrf @method('DELETE')
        <button class="text-xs text-red-600 hover:underline">🗑 লিস্টিং মুছুন</button>
    </form>
@endunless
@endsection

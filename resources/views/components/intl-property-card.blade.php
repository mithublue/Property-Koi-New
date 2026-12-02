@props(['property'])

@php
    $isEnglish = app()->getLocale() === 'en';
    $detail = $property->internationalDetail;
    $url = $property->publicUrl($isEnglish ? 'en' : 'bn');
    $approxBdt = $property->approx_bdt_price;
    $completionLabels = [
        'ready' => $isEnglish ? 'Ready to move' : 'রেডি',
        'under_construction' => $isEnglish ? 'Under construction' : 'নির্মাণাধীন',
        'off_plan' => $isEnglish ? 'Off-plan' : 'অফ-প্ল্যান',
    ];
@endphp

<article class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-lg transition-shadow duration-300 flex flex-col">
    <a href="{{ $url }}" class="relative block aspect-[4/3] bg-slate-100 overflow-hidden">
        <img src="{{ $property->cover_url }}" alt="{{ $property->title }}" loading="lazy" decoding="async"
             class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
            @if($detail?->citizenship_eligible)
                <span class="px-2 py-1 rounded-lg bg-rose-600 text-white text-[11px] font-bold shadow-sm">🛂 {{ $isEnglish ? 'Citizenship eligible' : 'নাগরিকত্ব যোগ্য' }}</span>
            @endif
            @if($detail?->has_installment)
                <span class="px-2 py-1 rounded-lg bg-white/95 text-slate-800 text-[11px] font-bold shadow-sm">💳 {{ $isEnglish ? 'Installments' : 'কিস্তি' }}</span>
            @endif
        </div>
        @if($detail)
            <span class="absolute bottom-3 left-3 px-2 py-1 rounded-lg bg-slate-900/80 text-white text-[11px] font-semibold">
                {{ $completionLabels[$detail->completion_status] ?? $detail->completion_status }}
            </span>
        @endif
    </a>

    <div class="p-4 flex flex-col gap-2 flex-1">
        <div>
            <p class="text-lg font-extrabold text-slate-900 leading-tight">
                @if($detail?->price_is_starting_from)<span class="text-xs font-semibold text-slate-500">{{ $isEnglish ? 'from' : 'শুরু' }}</span>@endif
                {{ $property->formatted_price }}
            </p>
            @if($approxBdt)
                <p class="text-xs text-slate-500">{{ $approxBdt }} <span class="text-slate-400">({{ $isEnglish ? 'approx.' : 'আনুমানিক' }})</span></p>
            @endif
        </div>

        <h3 class="text-sm font-bold text-slate-800 leading-snug line-clamp-2">
            <a href="{{ $url }}" class="hover:text-rose-700 focus:outline-none focus-visible:underline">{{ $property->title }}</a>
        </h3>

        @if($detail)
            <ul class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-600">
                @if($detail->room_format)
                    <li title="{{ $detail->roomFormatExplained($isEnglish) }}"><span class="font-bold text-slate-800">{{ $detail->room_format }}</span> <span class="text-slate-500">({{ $detail->roomFormatExplained($isEnglish) }})</span></li>
                @elseif($detail->bedrooms)
                    <li><span class="font-bold text-slate-800">{{ $detail->bedrooms }}</span> {{ $isEnglish ? 'bed' : 'বেড' }}</li>
                @endif
                @if($detail->size_net_sqm)
                    <li><span class="font-bold text-slate-800">{{ rtrim(rtrim(number_format($detail->size_net_sqm, 1), '0'), '.') }} m²</span> <span class="text-slate-400">≈ {{ number_format(\App\Models\PropertyInternationalDetail::sqmToSqft($detail->size_net_sqm)) }} sqft</span></li>
                @elseif($detail->size_sqft)
                    <li><span class="font-bold text-slate-800">{{ number_format($detail->size_sqft) }} sqft</span></li>
                @endif
            </ul>
            <p class="text-xs text-slate-500 flex items-center gap-1 mt-auto pt-1">
                <span aria-hidden="true">📍</span>{{ trim(($detail->district ? $detail->district . ', ' : '') . $detail->city) }}
            </p>
        @endif
    </div>
</article>

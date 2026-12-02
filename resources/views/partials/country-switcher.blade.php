{{-- Country switcher: Bangladesh | Turkey | Malaysia. Live markets for everyone; admins also see non-live ones (preview). --}}
@php
    $csEn = app()->getLocale() === 'en';
    $csCurrent = $intlNavMarket['code'] ?? 'BD';
    $csItems = [['code' => 'BD', 'url' => route('home'), 'label' => $csEn ? 'Bangladesh' : 'বাংলাদেশ', 'sub' => $csEn ? 'Land, flats, plots' : 'জমি, ফ্ল্যাট, প্লট', 'preview' => false]];
    foreach (config('markets.countries', []) as $csCode => $csCfg) {
        $csCode = strtoupper($csCode);
        if (empty($csCfg['slug']) || ! \App\Services\MarketService::canView($csCode)) {
            continue;
        }
        $csM = \App\Services\MarketService::find($csCode);
        $csItems[] = [
            'code' => $csCode,
            'url' => \App\Services\InternationalSeoService::localizedUrl($csM['slug'], $csEn ? 'en' : 'bn'),
            'label' => $csEn ? 'Property in ' . $csM['name']['en'] : $csM['name']['bn_in'] . ' প্রপার্টি',
            'sub' => $csEn ? 'For NRBs & investors' : 'প্রবাসী ও বিনিয়োগকারীদের জন্য',
            'preview' => ! \App\Services\MarketService::isLive($csCode),
        ];
    }
@endphp

@if(count($csItems) > 1)
    @if($variant === 'desktop')
        <div class="relative" x-data="{ openCountry: false }" @click.outside="openCountry = false">
            <button type="button" @click="openCountry = !openCountry" :aria-expanded="openCountry"
                    aria-label="{{ $csEn ? 'Choose country' : 'দেশ বাছুন' }}"
                    class="px-2.5 py-2 rounded-xl text-xs font-bold border border-slate-200 bg-white hover:bg-slate-50 inline-flex items-center gap-1.5 cursor-pointer">
                <x-market-flag :code="$csCurrent" class="w-5 h-3.5" />
                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform" :class="openCountry && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="openCountry" x-cloak x-transition class="absolute right-0 top-full pt-2 z-50">
                <div class="w-72 bg-white rounded-2xl shadow-xl border border-slate-200 p-2 space-y-0.5">
                    <p class="px-3 pt-1 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $csEn ? 'Where are you buying?' : 'কোথায় কিনতে চান?' }}</p>
                    @foreach($csItems as $item)
                        <a href="{{ $item['url'] }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl {{ $item['code'] === $csCurrent ? 'bg-emerald-50' : 'hover:bg-slate-50' }}">
                            <x-market-flag :code="$item['code']" class="w-7 h-5" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-slate-900">{{ $item['label'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $item['sub'] }}</span>
                            </span>
                            @if($item['preview'])<span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">{{ $csEn ? 'Preview' : 'প্রিভিউ' }}</span>@endif
                            @if($item['code'] === $csCurrent)<span class="text-emerald-600 font-black">✓</span>@endif
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <div class="p-2 bg-slate-50 border border-slate-200/80 rounded-xl mb-2">
            <p class="px-1 pb-1.5 text-xs font-bold text-slate-700">🌍 {{ $csEn ? 'Where are you buying?' : 'কোথায় কিনতে চান?' }}</p>
            <div class="grid gap-1.5" style="grid-template-columns: repeat({{ count($csItems) }}, minmax(0, 1fr))">
                @foreach($csItems as $item)
                    <a href="{{ $item['url'] }}" class="relative flex flex-col items-center gap-1 px-1 py-2 min-h-11 rounded-lg text-xs font-bold text-center {{ $item['code'] === $csCurrent ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200' }}">
                        <x-market-flag :code="$item['code']" class="w-6 h-4" />
                        <span>{{ \App\Services\MarketService::find($item['code'])['name'][$csEn ? 'en' : 'bn'] }}</span>
                        @if($item['preview'])<span class="absolute -top-1.5 -right-1 text-[9px] px-1 rounded bg-amber-400 text-amber-950">{{ $csEn ? 'Preview' : 'প্রিভিউ' }}</span>@endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endif

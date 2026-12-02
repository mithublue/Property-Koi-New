{{-- Market menu for /turkey, /malaysia pages. BD menu items (map, BD calculators) are hidden there. --}}
@php
    $m = $intlNavMarket;
    $en = app()->getLocale() === 'en';
    $loc = $en ? 'en' : 'bn';
    $u = fn (string $path = '') => \App\Services\InternationalSeoService::localizedUrl(trim($m['slug'] . '/' . $path, '/'), $loc);
    $is = fn (string ...$names) => request()->routeIs(...array_merge($names, array_map(fn ($n) => str_replace('intl.', 'intl.en.', $n), $names)));
    $cities = \App\Services\MarketService::cities($m['code']);
    $name = $m['name'][$en ? 'en' : 'bn'];
    $t = [
        'bd' => $en ? 'Bangladesh' : 'বাংলাদেশ',
        'home' => $en ? $name . ' home' : $name . ' হোম',
        'cities' => $en ? 'Cities' : 'শহর',
        'all' => $en ? 'All of ' . $name . ' →' : 'পুরো ' . $name . ' দেখুন →',
        'guides' => $en ? 'Guides' : 'গাইড',
        'calc' => $en ? 'Calculators' : 'হিসাব করুন',
        'cost' => $en ? 'What will it cost in total?' : 'সব মিলিয়ে খরচ কত পড়বে?',
        'yield' => $en ? 'How much rent can it earn?' : 'ভাড়া থেকে কত আসবে?',
        'chahida' => $en ? 'Tell us what you want' : 'কী খুঁজছেন, বলুন',
    ];
    $pill = 'px-3 py-2 rounded-xl text-sm font-semibold transition-all';
    $on = 'bg-rose-50 text-rose-700 font-bold';
    $off = 'text-slate-700 hover:text-rose-700 hover:bg-slate-100';
@endphp

@if($variant === 'desktop')
    <a href="{{ route('home') }}" class="{{ $pill }} {{ $off }} inline-flex items-center gap-1.5" title="{{ $t['bd'] }}">
        <x-market-flag code="BD" class="w-5 h-3.5" /><span class="hidden lg:inline">{{ $t['bd'] }}</span>
    </a>
    <a href="{{ $u() }}" class="{{ $pill }} inline-flex items-center gap-1.5 {{ $is('intl.hub') ? $on : $off }}">
        <x-market-flag :code="$m['code']" class="w-5 h-3.5" />{{ $t['home'] }}
    </a>
    @if($cities)
        <div class="relative" x-data="{ open: false }" @click.outside="open = false" @mouseleave="open = false">
            <button type="button" @click="open = !open" @mouseenter="open = true" :aria-expanded="open"
                    class="{{ $pill }} inline-flex items-center gap-1 cursor-pointer {{ $is('intl.city') ? $on : $off }}">
                {{ $t['cities'] }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="open" x-cloak x-transition class="absolute left-0 top-full pt-2 z-50">
                <div class="w-56 bg-white rounded-2xl shadow-xl border border-slate-200 p-2 space-y-0.5">
                    @foreach($cities as $citySlug => $city)
                        <a href="{{ $u($citySlug) }}" class="block px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->route('city') === $citySlug ? 'text-rose-700 bg-rose-50' : 'text-slate-700 hover:bg-slate-50' }}">{{ $city[$en ? 'en' : 'bn'] }}</a>
                    @endforeach
                    <a href="{{ $u() }}" class="block px-3 py-2 rounded-lg text-xs font-bold text-rose-700 hover:bg-rose-50 border-t border-slate-100 mt-1">{{ $t['all'] }}</a>
                </div>
            </div>
        </div>
    @endif
    <a href="{{ $u('guides') }}" class="{{ $pill }} {{ $is('intl.guides') ? $on : $off }}">{{ $t['guides'] }}</a>
    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @mouseleave="open = false">
        <button type="button" @click="open = !open" @mouseenter="open = true" :aria-expanded="open"
                class="{{ $pill }} inline-flex items-center gap-1 cursor-pointer {{ $is('intl.calculator.*') ? $on : $off }}">
            {{ $t['calc'] }}
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-cloak x-transition class="absolute left-0 top-full pt-2 z-50">
            <div class="w-64 bg-white rounded-2xl shadow-xl border border-slate-200 p-2 space-y-0.5">
                <a href="{{ $u('cost-calculator') }}" class="block px-3 py-2.5 rounded-lg text-sm font-semibold {{ $is('intl.calculator.cost') ? 'text-rose-700 bg-rose-50' : 'text-slate-700 hover:bg-slate-50' }}">🧮 {{ $t['cost'] }}</a>
                <a href="{{ $u('rental-yield-calculator') }}" class="block px-3 py-2.5 rounded-lg text-sm font-semibold {{ $is('intl.calculator.yield') ? 'text-rose-700 bg-rose-50' : 'text-slate-700 hover:bg-slate-50' }}">📈 {{ $t['yield'] }}</a>
            </div>
        </div>
    </div>
    <a href="{{ $u('chahida') }}" class="{{ $pill }} font-bold inline-flex items-center gap-1.5 {{ $is('intl.chahida') ? 'bg-slate-900 text-rose-200' : 'bg-rose-50 text-rose-800 hover:bg-rose-100 border border-rose-200' }}">
        <span>💬</span><span>{{ $t['chahida'] }}</span>
    </a>
@elseif($variant === 'mobile')
    @php $row = 'block px-4 py-3 rounded-xl text-base font-semibold'; @endphp
    <a href="{{ $u() }}" class="{{ $row }} {{ $is('intl.hub') ? 'bg-rose-50 text-rose-700 font-bold' : 'text-slate-800 bg-slate-50' }}">
        <span class="inline-flex items-center gap-2"><x-market-flag :code="$m['code']" class="w-5 h-3.5" /> {{ $t['home'] }}</span>
    </a>
    @if($cities)
        <div x-data="{ open: {{ $is('intl.city') ? 'true' : 'false' }} }" class="space-y-1">
            <button type="button" @click="open = !open" class="w-full flex items-center justify-between {{ $row }} text-slate-800 bg-slate-50 cursor-pointer">
                <span>{{ $t['cities'] }}</span>
                <svg class="w-4 h-4 transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </button>
            <div x-show="open" x-cloak class="pl-3 grid grid-cols-2 gap-1">
                @foreach($cities as $citySlug => $city)
                    <a href="{{ $u($citySlug) }}" class="px-3 py-2.5 rounded-lg text-sm font-semibold {{ request()->route('city') === $citySlug ? 'text-rose-700 bg-rose-50' : 'text-slate-700 bg-white border border-slate-100' }}">{{ $city[$en ? 'en' : 'bn'] }}</a>
                @endforeach
            </div>
        </div>
    @endif
    <a href="{{ $u('guides') }}" class="{{ $row }} {{ $is('intl.guides') ? 'bg-rose-50 text-rose-700 font-bold' : 'text-slate-800 bg-slate-50' }}">📚 {{ $t['guides'] }}</a>
    <a href="{{ $u('cost-calculator') }}" class="{{ $row }} {{ $is('intl.calculator.cost') ? 'bg-rose-50 text-rose-700 font-bold' : 'text-slate-800 bg-slate-50' }}">🧮 {{ $t['cost'] }}</a>
    <a href="{{ $u('rental-yield-calculator') }}" class="{{ $row }} {{ $is('intl.calculator.yield') ? 'bg-rose-50 text-rose-700 font-bold' : 'text-slate-800 bg-slate-50' }}">📈 {{ $t['yield'] }}</a>
    <a href="{{ $u('chahida') }}" class="block px-4 py-3.5 rounded-xl text-base font-bold text-center shadow-sm {{ $is('intl.chahida') ? 'bg-slate-900 text-rose-200' : 'bg-rose-600 text-white' }}">💬 {{ $t['chahida'] }}</a>
    <a href="{{ route('home') }}" class="{{ $row }} text-slate-600 bg-white border border-slate-200">
        <span class="inline-flex items-center gap-2">← <x-market-flag code="BD" class="w-5 h-3.5" /> {{ $en ? 'Back to Bangladesh property' : 'বাংলাদেশের প্রপার্টিতে ফিরুন' }}</span>
    </a>
@elseif($variant === 'bottom')
    @php $tab = 'flex flex-col items-center justify-center py-1 rounded-xl text-xs font-semibold'; $tabOn = 'text-rose-600 font-bold'; $tabOff = 'text-slate-500 hover:text-slate-900'; @endphp
    <a href="{{ $u() }}" class="{{ $tab }} {{ $is('intl.hub', 'intl.city', 'intl.show') ? $tabOn : $tabOff }}">
        <x-market-flag :code="$m['code']" class="w-6 h-4 mb-1" /><span class="truncate max-w-full">{{ $name }}</span>
    </a>
    <a href="{{ $u('guides') }}" class="{{ $tab }} {{ $is('intl.guides') ? $tabOn : $tabOff }}">
        <span class="text-lg leading-5 mb-0.5">📚</span><span>{{ $t['guides'] }}</span>
    </a>
    <a href="{{ $u('cost-calculator') }}" class="{{ $tab }} {{ $is('intl.calculator.*') ? $tabOn : $tabOff }}">
        <span class="text-lg leading-5 mb-0.5">🧮</span><span>{{ $en ? 'Cost' : 'খরচ' }}</span>
    </a>
    <a href="{{ $u('chahida') }}" class="{{ $tab }} {{ $is('intl.chahida') ? $tabOn : $tabOff }}">
        <span class="text-lg leading-5 mb-0.5">💬</span><span>{{ $en ? 'Ask us' : 'চাহিদা' }}</span>
    </a>
    <a href="{{ route('home') }}" class="{{ $tab }} {{ $tabOff }}">
        <x-market-flag code="BD" class="w-6 h-4 mb-1" /><span>{{ $en ? 'BD' : 'বাংলাদেশ' }}</span>
    </a>
@elseif($variant === 'footer')
    @php $li = 'text-slate-400 hover:text-rose-300 transition-colors flex items-center gap-2'; @endphp
    <div class="space-y-4">
        <h4 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-white m-0 pb-1 flex items-center gap-2"><x-market-flag :code="$m['code']" class="w-5 h-3.5" /> {{ $name }}</h4>
        <ul class="space-y-2.5 text-xs sm:text-sm list-none p-0 m-0">
            <li><a href="{{ $u() }}" class="{{ $li }}">› {{ $t['home'] }}</a></li>
            @foreach($cities as $citySlug => $city)
                <li><a href="{{ $u($citySlug) }}" class="{{ $li }}">› {{ $en ? 'Property in ' . $city['en'] : $city['bn_in'] . ' প্রপার্টি' }}</a></li>
            @endforeach
        </ul>
    </div>
    <div class="space-y-4">
        <h4 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-white m-0 pb-1">{{ $en ? 'Guides & tools' : 'গাইড ও হিসাব' }}</h4>
        <ul class="space-y-2.5 text-xs sm:text-sm list-none p-0 m-0">
            <li><a href="{{ $u('guides') }}" class="{{ $li }}">› {{ $en ? $name . ' buying guides' : $m['name']['bn'] . ' কেনার গাইড' }}</a></li>
            <li><a href="{{ $u('cost-calculator') }}" class="{{ $li }}">› {{ $t['cost'] }}</a></li>
            <li><a href="{{ $u('rental-yield-calculator') }}" class="{{ $li }}">› {{ $t['yield'] }}</a></li>
            <li><a href="{{ $u('chahida') }}" class="{{ $li }}">› {{ $t['chahida'] }}</a></li>
            <li><a href="{{ route('home') }}" class="text-emerald-300 hover:text-emerald-200 font-semibold flex items-center gap-2"><x-market-flag code="BD" class="w-5 h-3.5" /> {{ $en ? 'Bangladesh property' : 'বাংলাদেশের প্রপার্টি' }}</a></li>
        </ul>
    </div>
@endif

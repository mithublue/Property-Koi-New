{{-- Price in the listing's own currency first, then helpers for BD buyers. Expects $property, $detail, $secondaryPrice, $approxBdt, $fxDate, $t --}}
<p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">
    {{ $detail->price_is_starting_from ? $t('দাম শুরু', 'Price from') : $t('দাম', 'Price') }}
</p>
<p class="text-2xl sm:text-3xl font-extrabold text-slate-900 leading-tight">{{ $property->formatted_price }}</p>
@if($secondaryPrice || $approxBdt)
    <p class="text-sm text-slate-600 mt-0.5">
        {{ collect([$secondaryPrice, $approxBdt])->filter()->implode(' · ') }}
    </p>
    <p class="text-[11px] text-slate-400">
        {{ $t('আনুমানিক রেটে', 'At approx. rate') }}@if($fxDate) ({{ $fxDate }})@endif — {{ $t('চূড়ান্ত দাম মূল মুদ্রায়', 'final price is in the original currency') }}
    </p>
@endif
@if(!$detail->size_net_sqm && $detail->size_sqft && $property->raw_price > 0)
    <p class="text-xs text-slate-500 mt-2">{{ $t('প্রতি sqft:', 'Per sqft:') }} <span class="font-semibold text-slate-700">{{ \App\Services\MoneyFormatter::format($property->raw_price / $detail->size_sqft, $property->currency ?: 'MYR') }}</span></p>
@endif
@if($detail->size_net_sqm && $property->raw_price > 0)
    <p class="text-xs text-slate-500 mt-2">{{ $t('প্রতি m² (নেট):', 'Per m² (net):') }} <span class="font-semibold text-slate-700">{{ \App\Services\MoneyFormatter::format($property->raw_price / $detail->size_net_sqm, $property->currency ?: 'USD') }}</span></p>
@endif

<?php

/*
|--------------------------------------------------------------------------
| Property Markets (countries)
|--------------------------------------------------------------------------
|
| One entry per country Property Koi lists properties in. Only `BD` is live.
| TR / MY become live in roadmap Phase 1 (content/INTERNATIONAL_EXPANSION_ROADMAP.md).
|
| Legal / market numbers (citizenship thresholds, stamp duty, minimum foreign
| purchase price, ...) do NOT belong here. They live in the `market_facts` table
| with a source URL and verified date.
|
| UX note: buyers of each market are used to that market's own conventions.
| Show sizes, room formats and prices the way local portals do, with a BD-friendly
| helper next to it (e.g. "2+1 (২ বেডরুম + ১ লিভিং)", "≈ ৳ 5.4 কোটি").
|
*/

return [

    'default' => 'BD',

    'countries' => [

        'BD' => [
            'is_live' => true,
            'slug' => null, // existing BD URLs stay as they are
            'name' => ['bn' => 'বাংলাদেশ', 'en' => 'Bangladesh'],
            'flag' => '🇧🇩',
            'currency' => 'BDT',
            'display_currencies' => ['BDT'],
            'area_unit' => 'sqft', // land uses katha
            'room_format' => 'bedrooms', // 3 bed, 3 bath
            'timezone' => 'Asia/Dhaka',
        ],

        'TR' => [
            'is_live' => false,
            'slug' => 'turkey',
            'name' => ['bn' => 'তুরস্ক', 'en' => 'Turkey'],
            'flag' => '🇹🇷',
            'currency' => 'USD', // Turkish developers quote foreigners in USD; TRY shown as secondary
            'display_currencies' => ['USD', 'TRY'],
            'area_unit' => 'sqm', // show Net vs Gross m²
            'room_format' => 'plus_one', // 1+1, 2+1, 3+1
            'timezone' => 'Europe/Istanbul',
            'whatsapp_setting' => 'market_tr_whatsapp', // admin-set; falls back to site WhatsApp
            'cities' => [
                'istanbul' => ['bn' => 'ইস্তাম্বুল', 'en' => 'Istanbul'],
                'antalya' => ['bn' => 'আন্তালিয়া', 'en' => 'Antalya'],
                'alanya' => ['bn' => 'আলানিয়া', 'en' => 'Alanya'],
                'bodrum' => ['bn' => 'বোদরুম', 'en' => 'Bodrum'],
                'ankara' => ['bn' => 'আঙ্কারা', 'en' => 'Ankara'],
                'izmir' => ['bn' => 'ইজমির', 'en' => 'Izmir'],
            ],
        ],

        'MY' => [
            'is_live' => false,
            'slug' => 'malaysia',
            'name' => ['bn' => 'মালয়েশিয়া', 'en' => 'Malaysia'],
            'flag' => '🇲🇾',
            'currency' => 'MYR',
            'display_currencies' => ['MYR', 'USD'],
            'area_unit' => 'sqft',
            'room_format' => 'bedrooms',
            'timezone' => 'Asia/Kuala_Lumpur',
            'whatsapp_setting' => 'market_my_whatsapp',
            'cities' => [
                'kuala-lumpur' => ['bn' => 'কুয়ালালামপুর', 'en' => 'Kuala Lumpur'],
                'selangor' => ['bn' => 'সেলাঙ্গর', 'en' => 'Selangor'],
                'penang' => ['bn' => 'পেনাং', 'en' => 'Penang'],
                'johor' => ['bn' => 'জোহর', 'en' => 'Johor'],
            ],
        ],

    ],

    /*
    | Currency symbols used by App\Services\MoneyFormatter.
    | Exchange rates are admin-editable settings (`fx_rate_{code}_bdt`, BDT per 1 unit),
    | never hard-coded. When a rate is missing, no "≈ ৳" approximation is shown.
    */
    'currencies' => [
        'BDT' => ['symbol' => '৳', 'symbol_position' => 'before', 'space' => false],
        'USD' => ['symbol' => '$', 'symbol_position' => 'before', 'space' => false],
        'TRY' => ['symbol' => '₺', 'symbol_position' => 'before', 'space' => false],
        'MYR' => ['symbol' => 'RM', 'symbol_position' => 'before', 'space' => true],
    ],

];

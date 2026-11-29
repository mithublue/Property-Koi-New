<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default & Fallback Locales
    |--------------------------------------------------------------------------
    |
    | The default application locale (Bengali for Bangladesh).
    |
    */
    'default_locale' => env('APP_LOCALE', 'bn'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Persistence Configuration
    |--------------------------------------------------------------------------
    |
    | Cookie and localStorage persistence keys.
    |
    */
    'cookie_name' => 'propertykoi_locale',
    'cookie_lifetime_days' => 365,

    /*
    |--------------------------------------------------------------------------
    | Location-based Locale Mapping
    |--------------------------------------------------------------------------
    |
    | When no user preference is stored, detect by country code:
    | - Visitors from Bangladesh (BD) get Bengali ('bn') by default.
    | - Visitors from outside Bangladesh (NRBs, Diaspora, Expatriates) get English ('en') by default.
    |
    */
    'country_locale_map' => [
        'BD' => 'bn',
    ],
    'international_default_locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Supported Locales Registry
    |--------------------------------------------------------------------------
    |
    | Extensible catalog of supported languages. Adding a new language in the future
    | (e.g., Arabic 'ar', etc.) only requires adding its profile here and its
    | corresponding JSON translation file under lang/{code}.json.
    |
    */
    'supported_locales' => [
        'bn' => [
            'code'      => 'bn',
            'name'      => 'বাংলা',
            'native'    => 'বাংলা',
            'short'     => 'বাং',
            'flag'      => '🇧🇩',
            'regional'  => 'bn_BD',
            'dir'       => 'ltr',
        ],
        'en' => [
            'code'      => 'en',
            'name'      => 'English',
            'native'    => 'English',
            'short'     => 'EN',
            'flag'      => '🇬🇧',
            'regional'  => 'en_US',
            'dir'       => 'ltr',
        ],
    ],
];

<?php

namespace App\Services;

use App\Models\Property;

/**
 * SEO / AEO helpers for the international (TR / MY) section.
 *
 * Kept separate from SeoService (BD / Aftabnagar specific). Phase 0 only builds the pieces;
 * public pages start using them in roadmap Phase 1 (content/INTERNATIONAL_EXPANSION_ROADMAP.md).
 *
 * URL rules: Bangla is the default (/turkey/...), English is prefixed (/en/turkey/...).
 */
class InternationalSeoService
{
    public const LOCALES = ['bn', 'en'];

    public const DEFAULT_LOCALE = 'bn';

    /**
     * @return array<string, mixed>|null
     */
    public static function market(string $countryCode): ?array
    {
        return config('markets.countries.' . strtoupper($countryCode));
    }

    /**
     * Absolute URL for a path in the given locale. "turkey/istanbul" → /turkey/istanbul or /en/turkey/istanbul.
     */
    public static function localizedUrl(string $path, string $locale = self::DEFAULT_LOCALE): string
    {
        $path = trim($path, '/');

        if ($locale === self::DEFAULT_LOCALE) {
            return url($path);
        }

        return url($locale . ($path === '' ? '' : '/' . $path));
    }

    /**
     * hreflang alternates for a path: bn, en and x-default (Bangla).
     *
     * @return array<string, string>
     */
    public static function hreflangAlternates(string $path): array
    {
        $alternates = [];

        foreach (self::LOCALES as $locale) {
            $alternates[$locale] = self::localizedUrl($path, $locale);
        }

        $alternates['x-default'] = self::localizedUrl($path, self::DEFAULT_LOCALE);

        return $alternates;
    }

    /**
     * RealEstateListing JSON-LD for a foreign listing. Price stays in the listing's own currency;
     * the "≈ ৳" helper is display-only and never goes into schema.
     *
     * @return array<string, mixed>
     */
    public static function listingSchema(Property $property, string $url): array
    {
        $market = self::market($property->country ?? 'BD');
        $price = $property->raw_price;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $property->title,
            'url' => $url,
            'datePosted' => optional($property->created_at)->toAtomString(),
            'dateModified' => optional($property->updated_at)->toAtomString(),
            'contentLocation' => array_filter([
                '@type' => 'Place',
                'name' => trim(($property->sub_area ? $property->sub_area . ', ' : '') . ($property->area ?? '')),
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $property->area,
                    'addressCountry' => strtoupper($property->country ?? 'BD'),
                ],
            ]),
        ];

        if ($property->cover_url) {
            $schema['image'] = $property->cover_url;
        }

        if ($price > 0) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => round($price, 2),
                'priceCurrency' => strtoupper($property->currency ?: ($market['currency'] ?? 'BDT')),
                'availability' => 'https://schema.org/InStock',
                'url' => $url,
            ];
        }

        return $schema;
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public static function breadcrumbSchema(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ], $items, array_keys($items)),
        ];
    }

    /**
     * @param  array<int, array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    public static function faqSchema(array $faqs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
            ], $faqs),
        ];
    }

    /**
     * Thin-content guard: hub / city pages stay noindex until they have enough to answer a buyer.
     */
    public static function shouldIndexHub(int $liveListings, int $publishedGuides, int $minimumListings = 6, int $minimumGuides = 2): bool
    {
        return $liveListings >= $minimumListings || $publishedGuides >= $minimumGuides;
    }
}

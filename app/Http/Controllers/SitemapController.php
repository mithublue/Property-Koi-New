<?php

namespace App\Http\Controllers;

use App\Models\Guide;
use App\Models\Property;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $properties = Property::where('status', 'live')
            ->orderBy('updated_at', 'desc')
            ->limit(5000)
            ->get();

        $guides = Guide::published()
            ->orderBy('updated_at', 'desc')
            ->limit(1000)
            ->get();

        $latestUpdate = ($properties->first() && $properties->first()->updated_at)
            ? $properties->first()->updated_at->toAtomString()
            : now()->toAtomString();

        $staticPages = [
            ['url' => url('/'), 'priority' => '1.0', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/properties'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/land-search'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/flat-search'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/land-share-search'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/commercial-search'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/building-search'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/chahida'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => route('guides.aftabnagar'), 'priority' => '1.0', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/sell-by-voice'), 'priority' => '0.9', 'freq' => 'weekly', 'lastmod' => $latestUpdate],
            ['url' => url('/map-view'), 'priority' => '0.7', 'freq' => 'weekly', 'lastmod' => $latestUpdate],
            ['url' => url('/guides'), 'priority' => '0.9', 'freq' => 'daily', 'lastmod' => $latestUpdate],
            ['url' => url('/calculators'), 'priority' => '0.9', 'freq' => 'weekly', 'lastmod' => $latestUpdate],
            ['url' => url('/calculators/registration'), 'priority' => '0.9', 'freq' => 'weekly', 'lastmod' => $latestUpdate],
            ['url' => url('/calculators/land-share-roi'), 'priority' => '0.9', 'freq' => 'weekly', 'lastmod' => $latestUpdate],
            ['url' => url('/valuation'), 'priority' => '0.9', 'freq' => 'weekly', 'lastmod' => $latestUpdate],
        ];

        foreach (\App\Services\SeoService::getAreaTypeHubUrls() as $hubUrl) {
            $staticPages[] = ['url' => $hubUrl, 'priority' => '0.85', 'freq' => 'daily', 'lastmod' => $latestUpdate];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

        foreach ($staticPages as $sp) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($sp['url'], ENT_XML1, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>{$sp['lastmod']}</lastmod>\n";
            $xml .= "    <changefreq>{$sp['freq']}</changefreq>\n";
            $xml .= "    <priority>{$sp['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($guides as $guide) {
            $guideUrl = route('guides.show', $guide->slug);
            $guideLastMod = $guide->updated_at ? $guide->updated_at->toAtomString() : now()->toAtomString();
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($guideUrl, ENT_XML1, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>" . $guideLastMod . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>" . ($guide->is_featured ? '0.9' : '0.8') . "</priority>\n";

            if ($guide->cover_url) {
                $xml .= "    <image:image>\n";
                $xml .= "      <image:loc>" . htmlspecialchars($guide->cover_url, ENT_XML1, 'UTF-8') . "</image:loc>\n";
                $xml .= "      <image:title>" . htmlspecialchars($guide->title, ENT_XML1, 'UTF-8') . "</image:title>\n";
                $xml .= "    </image:image>\n";
            }

            $xml .= "  </url>\n";
        }

        foreach ($properties as $prop) {
            $slugOrId = $prop->slug ?: $prop->id;
            $propUrl = url('/property/' . $slugOrId);
            $propLastMod = $prop->updated_at ? $prop->updated_at->toAtomString() : now()->toAtomString();
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($propUrl, ENT_XML1, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>" . $propLastMod . "</lastmod>\n";
            $xml .= "    <changefreq>daily</changefreq>\n";
            $xml .= "    <priority>" . ($prop->is_featured ? '0.9' : '0.8') . "</priority>\n";

            if ($prop->cover_url) {
                $xml .= "    <image:image>\n";
                $xml .= "      <image:loc>" . htmlspecialchars($prop->cover_url, ENT_XML1, 'UTF-8') . "</image:loc>\n";
                $xml .= "      <image:title>" . htmlspecialchars($prop->title, ENT_XML1, 'UTF-8') . "</image:title>\n";
                $xml .= "    </image:image>\n";
            }

            $xml .= "  </url>\n";
        }

        $xml .= $this->internationalEntries();

        $xml .= '</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'X-Robots-Tag' => 'noindex, follow',
        ]);
    }

    /**
     * Turkey / Malaysia pages (only for markets that are live): hub, cities with listings, listings.
     * Each URL is listed in bn and en with hreflang alternates.
     */
    protected function internationalEntries(): string
    {
        $xml = '';

        foreach (config('markets.countries', []) as $code => $market) {
            if ($code === 'BD' || empty($market['slug']) || !\App\Services\MarketService::isLive($code)) {
                continue;
            }

            $listings = Property::inCountry($code)
                ->with('internationalDetail')
                ->where('status', 'live')
                ->whereHas('internationalDetail')
                ->orderBy('updated_at', 'desc')
                ->limit(5000)
                ->get();

            $lastmod = optional($listings->first()?->updated_at)->toAtomString() ?? now()->toAtomString();
            $paths = [
                [$market['slug'], $lastmod, '0.9'],
                [$market['slug'] . '/chahida', $lastmod, '0.7'],
                [$market['slug'] . '/guides', $lastmod, '0.7'],
                [$market['slug'] . '/rental-yield-calculator', $lastmod, '0.7'],
            ];
            $paths[] = [$market['slug'] . '/cost-calculator', $lastmod, '0.8'];

            $citiesWithListings = $listings->pluck('internationalDetail.city')->filter()->unique();
            foreach ($market['cities'] ?? [] as $citySlug => $names) {
                if ($citiesWithListings->contains($names['en'])) {
                    $paths[] = [$market['slug'] . '/' . $citySlug, $lastmod, '0.8'];
                }
            }

            foreach ($listings as $listing) {
                $paths[] = [$market['slug'] . '/property/' . $listing->slug, $listing->updated_at?->toAtomString() ?? $lastmod, '0.8'];
            }

            foreach ($paths as [$path, $modified, $priority]) {
                $alternates = \App\Services\InternationalSeoService::hreflangAlternates($path);
                foreach (\App\Services\InternationalSeoService::LOCALES as $locale) {
                    $xml .= "  <url>\n";
                    $xml .= '    <loc>' . htmlspecialchars($alternates[$locale], ENT_XML1, 'UTF-8') . "</loc>\n";
                    $xml .= "    <lastmod>{$modified}</lastmod>\n";
                    $xml .= "    <priority>{$priority}</priority>\n";
                    foreach ($alternates as $hreflang => $href) {
                        $xml .= '    <xhtml:link rel="alternate" hreflang="' . $hreflang . '" href="' . htmlspecialchars($href, ENT_XML1, 'UTF-8') . "\" />\n";
                    }
                    $xml .= "  </url>\n";
                }
            }
        }

        return $xml;
    }

    public function indexnow(string $key): Response
    {
        $expectedKey = \App\Services\SeoService::getIndexNowKey();
        if ($key === $expectedKey || $key === env('INDEXNOW_KEY', '49826f03d98748369324024874288289')) {
            return response($key, 200, [
                'Content-Type' => 'text/plain; charset=utf-8',
                'X-Robots-Tag' => 'noindex',
            ]);
        }

        abort(404);
    }
}

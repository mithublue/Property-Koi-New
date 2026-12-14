<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyLandDetail;
use App\Services\SeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgrammaticSeoAndAeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_programmatic_area_type_landing_page_renders_properties_answer_box_and_itemlist_schema(): void
    {
        $aftabPlot = Property::create([
            'title'         => 'আফতাবনগর এল ব্লকে ৫ কাঠা দক্ষিণমুখী প্লট',
            'slug'          => 'aftabnagar-l-block-5-katha-seo-test',
            'property_code' => 'PK-91001',
            'type'          => 'land',
            'purpose'       => 'sale',
            'area'          => 'Aftabnagar',
            'block'         => 'L',
            'price'         => 50000000,
            'status'        => 'live',
        ]);
        PropertyLandDetail::create([
            'property_id'     => $aftabPlot->id,
            'katha_size'      => 5.0,
            'price_per_katha' => 10000000,
            'price_total'     => 50000000,
        ]);

        $bashFlat = Property::create([
            'title'         => 'বসুন্ধরা সি ব্লকে ১৫০০ বর্গফুট ফ্ল্যাট',
            'slug'          => 'bashundhara-c-block-1500-sqft-flat',
            'property_code' => 'PK-91002',
            'type'          => 'flat',
            'purpose'       => 'sale',
            'area'          => 'Bashundhara R/A',
            'block'         => 'C',
            'price'         => 15000000,
            'status'        => 'live',
        ]);

        $res = $this->get(route('properties.area-type', ['areaSlug' => 'aftabnagar', 'typeSlug' => 'land']));
        $res->assertStatus(200);
        $res->assertSee('আফতাবনগর-এ জমি ও প্লট বিক্রয়');
        $res->assertSee('Plots &amp; Land in Aftabnagar', false);
        $res->assertSee('আফতাবনগর এল ব্লকে ৫ কাঠা দক্ষিণমুখী প্লট');
        $res->assertDontSee('বসুন্ধরা সি ব্লকে ১৫০০ বর্গফুট ফ্ল্যাট');
        $res->assertSee('"@type": "ItemList"', false);
        $res->assertSee('"@type": "BreadcrumbList"', false);
        $res->assertSee('"@type": "FAQPage"', false);
    }

    public function test_area_only_landing_and_invalid_slug_404(): void
    {
        $this->get(route('properties.area', ['areaSlug' => 'bashundhara']))
            ->assertStatus(200)
            ->assertSee('বসুন্ধরা আ/এ-এ সকল ভেরিফাইড প্রপার্টি বিক্রয়');

        $this->get('/properties/unknown-city-xyz/land')->assertStatus(404);
        $this->get('/properties/aftabnagar/spaceship')->assertStatus(404);
    }

    public function test_sitemap_includes_building_search_and_programmatic_area_type_urls(): void
    {
        $res = $this->get('/sitemap.xml');
        $res->assertStatus(200);
        $res->assertSee('/building-search', false);
        $res->assertSee('/properties/aftabnagar/land', false);
        $res->assertSee('/properties/bashundhara/flat', false);
        $res->assertSee('/properties/uttara/building', false);
        $res->assertSee('/properties/aftabnagar/land-share', false);
    }

    public function test_robots_and_llms_files_exist_with_ai_crawler_and_full_feed_context(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('GPTBot', $robots);
        $this->assertStringContainsString('OAI-SearchBot', $robots);
        $this->assertStringContainsString('PerplexityBot', $robots);
        $this->assertStringContainsString('llms-full.txt', $robots);

        $llms = file_get_contents(public_path('llms.txt'));
        $this->assertStringContainsString('/building-search', $llms);
        $this->assertStringContainsString('/properties/aftabnagar/land', $llms);
        $this->assertStringContainsString('llms-full.txt', $llms);

        $llmsFull = file_get_contents(public_path('llms-full.txt'));
        $this->assertStringContainsString('https://propertykoi.com/properties/bashundhara/flat', $llmsFull);
        $this->assertStringContainsString('https://propertykoi.com/properties/uttara/building', $llmsFull);

        $this->assertCount(50, SeoService::getAreaTypeHubUrls());
    }

    public function test_all_category_search_hubs_include_answer_box_speakable_and_itemlist_schema(): void
    {
        $routes = [
            'properties.land'       => 'land',
            'properties.flat'       => 'flat',
            'properties.building'   => 'building',
            'properties.share'      => 'land_share',
            'properties.commercial' => 'commercial',
        ];

        foreach ($routes as $routeName => $type) {
            Property::create([
                'title'         => "Test {$type} listing",
                'slug'          => "test-{$type}-" . uniqid(),
                'property_code' => 'PK-' . random_int(10000, 99999),
                'type'          => $type,
                'purpose'       => 'sale',
                'area'          => 'Aftabnagar',
                'price'         => 10000000,
                'status'        => 'live',
            ]);

            $res = $this->get(route($routeName));
            $res->assertStatus(200);
            $res->assertSee('aeo-answer-box', false);
            $res->assertSee('"@type": "CollectionPage"', false);
            $res->assertSee('"@type": "SpeakableSpecification"', false);
            $res->assertSee('"@type": "ItemList"', false);
            $res->assertSee('EN Summary:');
        }
    }
}

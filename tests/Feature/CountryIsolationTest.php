<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyLandDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Locks Bangladesh behaviour and checks that foreign (TR/MY) properties never leak into BD surfaces.
 *
 * See content/INTERNATIONAL_EXPANSION_ROADMAP.md (Phase 0).
 */
class CountryIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeLandProperty(array $overrides = [], float $priceTotal = 25000000): Property
    {
        $property = Property::create(array_merge([
            'property_code' => 'PK-BD-' . uniqid(),
            'title' => '3 Katha Plot in Aftabnagar Block C',
            'slug' => 'plot-aftabnagar-c-' . uniqid(),
            'type' => 'land',
            'area' => 'Aftabnagar',
            'block' => 'C',
            'status' => 'live',
            'created_by_user_id' => $this->admin->id,
        ], $overrides));

        PropertyLandDetail::create([
            'property_id' => $property->id,
            'katha_size' => 3,
            'price_total' => $priceTotal,
            'price_per_katha' => $priceTotal / 3,
        ]);

        return $property->fresh();
    }

    public function test_bd_formatted_price_output_is_unchanged(): void
    {
        app()->setLocale('bn');
        $this->assertSame('৳2.50 কোটি', $this->makeLandProperty([], 25000000)->formatted_price);
        $this->assertSame('৳45.00 লাখ', $this->makeLandProperty([], 4500000)->formatted_price);
        $this->assertSame('৳95,000', $this->makeLandProperty([], 95000)->formatted_price);

        app()->setLocale('en');
        $this->assertSame('৳2.50 Crore', $this->makeLandProperty([], 25000000)->formatted_price);
        $this->assertSame('৳45.00 Lac', $this->makeLandProperty([], 4500000)->formatted_price);
    }

    public function test_foreign_price_uses_own_currency_and_optional_bdt_helper(): void
    {
        app()->setLocale('bn');
        $usd = $this->makeLandProperty(['country' => 'TR', 'currency' => 'USD'], 450000);
        $myr = $this->makeLandProperty(['country' => 'MY', 'currency' => 'MYR'], 1200000);

        $this->assertSame('$450,000', $usd->formatted_price);
        $this->assertSame('RM 1,200,000', $myr->formatted_price);
        $this->assertNull($usd->approx_bdt_price, 'No rate set → no approximation');
        $this->assertNull($this->makeLandProperty()->approx_bdt_price, 'BD listing → no approximation');

        \App\Models\Setting::set('fx_rate_usd_bdt', 120);
        $this->assertSame('≈ ৳5.40 কোটি', $usd->approx_bdt_price);
    }

    public function test_market_fact_lookup_and_staleness(): void
    {
        $fresh = \App\Models\MarketFact::create([
            'country' => 'TR',
            'key' => 'example_threshold',
            'value' => '123',
            'verified_at' => now()->subDays(10),
        ]);
        $old = \App\Models\MarketFact::create([
            'country' => 'MY',
            'key' => 'example_rate',
            'value' => '4',
            'value_type' => 'percent',
            'verified_at' => now()->subDays(200),
        ]);

        $this->assertSame('123', \App\Models\MarketFact::valueFor('tr', 'example_threshold'));
        $this->assertSame('n/a', \App\Models\MarketFact::valueFor('TR', 'missing_key', 'n/a'));
        $this->assertFalse($fresh->isStale());
        $this->assertTrue($old->isStale());
    }

    public function test_international_seo_helpers(): void
    {
        $usd = $this->makeLandProperty(['country' => 'TR', 'currency' => 'USD', 'area' => 'Istanbul'], 450000);
        \App\Models\Setting::set('fx_rate_usd_bdt', 120);

        $schema = \App\Services\InternationalSeoService::listingSchema($usd, 'https://example.test/turkey/property/x');
        $this->assertSame('USD', $schema['offers']['priceCurrency']);
        $this->assertEquals(450000, $schema['offers']['price']);
        $this->assertSame('TR', $schema['contentLocation']['address']['addressCountry']);
        $this->assertStringNotContainsString('৳', json_encode($schema, JSON_UNESCAPED_UNICODE));

        $alternates = \App\Services\InternationalSeoService::hreflangAlternates('turkey/istanbul');
        $this->assertSame(url('turkey/istanbul'), $alternates['bn']);
        $this->assertSame(url('en/turkey/istanbul'), $alternates['en']);
        $this->assertSame($alternates['bn'], $alternates['x-default']);

        $this->assertFalse(\App\Services\InternationalSeoService::shouldIndexHub(2, 0));
        $this->assertTrue(\App\Services\InternationalSeoService::shouldIndexHub(6, 0));
    }

    public function test_duplicate_property_sitemap_redirects_to_main_sitemap(): void
    {
        $this->get('/property-sitemap.xml')->assertStatus(301)->assertRedirect('/sitemap.xml');
    }

    public function test_bd_live_property_is_visible_on_public_pages_and_sitemap(): void
    {
        $property = $this->makeLandProperty();

        $this->get(route('property.show', $property->slug))->assertOk()->assertSee($property->title);
        $this->get('/land-search')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/property/' . $property->slug, false);
    }

    public function test_existing_rows_default_to_bangladesh(): void
    {
        $property = $this->makeLandProperty();

        $this->assertSame('BD', $property->country);
        $this->assertSame('BDT', $property->currency);
        $this->assertTrue($property->isBangladesh());
    }

    public function test_foreign_property_is_hidden_from_default_queries(): void
    {
        $this->makeLandProperty();
        $this->makeLandProperty(['country' => 'TR', 'currency' => 'USD', 'title' => 'Istanbul 2+1 Flat']);

        $this->assertSame(1, Property::count());
        $this->assertSame(2, Property::withoutCountryScope()->count());
        $this->assertSame(1, Property::inCountry('tr')->count());
    }

    public function test_foreign_property_never_leaks_to_public_pages_or_sitemap(): void
    {
        $foreign = $this->makeLandProperty([
            'country' => 'TR',
            'currency' => 'USD',
            'title' => 'Istanbul Leak Check Listing',
            'slug' => 'istanbul-leak-check-listing',
        ]);

        $this->get(route('property.show', $foreign->slug))->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('Istanbul Leak Check Listing');
        $this->get('/properties')->assertOk()->assertDontSee('Istanbul Leak Check Listing');
        $this->get('/land-search')->assertOk()->assertDontSee('Istanbul Leak Check Listing');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('istanbul-leak-check-listing', false);
    }

    public function test_foreign_property_triggers_no_bd_side_effects(): void
    {
        $foreign = $this->makeLandProperty(['country' => 'TR', 'currency' => 'USD']);

        $match = \App\Services\BuyerDemandMatchService::matchNewProperty($foreign);
        $this->assertSame(0, $match['matched_demands']);

        $facebook = \App\Services\FacebookAutoPostService::postProperty($foreign);
        $this->assertFalse($facebook['success']);
        $this->assertStringContainsString('non-BD', $facebook['error']);

        $telegram = \App\Services\TelegramService::sendPropertyPublishedAlert($foreign);
        $this->assertFalse($telegram['success']);
        $this->assertStringContainsString('non-BD', $telegram['error']);
    }

    public function test_admin_can_open_foreign_property_and_scope_resets_after_request(): void
    {
        $foreign = $this->makeLandProperty(['country' => 'MY', 'currency' => 'MYR', 'title' => 'KLCC Condo Admin Check']);

        $this->actingAs($this->admin)
            ->get(route('admin.properties.edit', $foreign))
            ->assertRedirect(route('admin.international.edit', $foreign));

        $this->actingAs($this->admin)
            ->get(route('admin.international.edit', $foreign))
            ->assertOk();

        $this->get('/properties')->assertOk()->assertDontSee('KLCC Condo Admin Check');
        $this->assertSame(0, Property::count());
    }
}

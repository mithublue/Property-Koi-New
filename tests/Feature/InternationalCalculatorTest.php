<?php

namespace Tests\Feature;

use App\Models\MarketFact;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Roadmap Phase 3: cost + rental-yield calculators read only verified market facts.
 */
class InternationalCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('market_live_tr', '1');
    }

    public function test_cost_calculator_renders_without_facts_and_invents_no_numbers(): void
    {
        $this->get('/turkey/cost-calculator')
            ->assertOk()
            ->assertSee('তুরস্কে প্রপার্টি কেনার মোট খরচ ক্যালকুলেটর')
            ->assertSee('"@type": "WebApplication"', false)
            ->assertSee('hreflang="en"', false)
            ->assertSee('thresholds: []', false);
    }

    public function test_cost_calculator_uses_facts_with_sources(): void
    {
        MarketFact::create(['country' => 'TR', 'key' => 'tapu_fee_percent', 'value' => '4', 'value_type' => 'percent', 'source_name' => 'TKGM', 'source_url' => 'https://example.gov.tr/tapu', 'verified_at' => now()]);
        MarketFact::create(['country' => 'TR', 'key' => 'citizenship_min_investment_usd', 'value' => '400000', 'value_type' => 'money', 'source_url' => 'https://example.gov.tr/cbi', 'verified_at' => now()]);

        $this->get('/en/turkey/cost-calculator?price=450000')
            ->assertOk()
            ->assertSee('Turkey property buying cost calculator')
            ->assertSee('Citizenship price condition')
            ->assertSee('price: 450000', false)
            ->assertSee('example.gov.tr', false)
            ->assertSee('TKGM', false);
    }

    public function test_rental_yield_calculator_renders_both_languages(): void
    {
        $this->get('/turkey/rental-yield-calculator')->assertOk()->assertSee('ভাড়া আয়');
        $this->get('/en/turkey/rental-yield-calculator?price=180000&rent=850')->assertOk()->assertSee('Rental yield calculator')->assertSee('rent: 850', false);
    }

    public function test_calculators_hidden_until_live_and_listed_in_sitemap_when_live(): void
    {
        $this->get('/sitemap.xml')->assertSee(url('turkey/cost-calculator'), false);

        Setting::set('market_live_tr', '0');
        $this->get('/turkey/cost-calculator')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee(url('turkey/cost-calculator'), false);
    }

    public function test_malaysia_cost_calculator_uses_state_minimum(): void
    {
        Setting::set('market_live_my', '1');
        $this->get('/malaysia/cost-calculator')->assertOk()->assertSee('মালয়েশিয়ায় প্রপার্টি কেনার মোট খরচ ক্যালকুলেটর')->assertSee('stamp_duty_percent', false);

        MarketFact::create(['country' => 'MY', 'key' => 'foreign_min_price_myr_kuala_lumpur', 'value' => '1000000', 'value_type' => 'money', 'currency' => 'MYR', 'source_url' => 'https://example.gov.my/kl', 'verified_at' => now()]);
        $this->get('/en/malaysia/cost-calculator?price=1200000')
            ->assertOk()
            ->assertSee('Foreign buyer minimum in Kuala Lumpur')
            ->assertSee('"priceCurrency": "MYR"', false);
        $this->get('/malaysia/rental-yield-calculator')->assertOk()->assertSee('মেইনটেন্যান্স');
    }

    public function test_bd_calculators_index_links_turkey_tools_when_live(): void
    {
        $this->get('/calculators')->assertOk()->assertSee(url('turkey/cost-calculator'), false);
    }
}

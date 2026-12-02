<?php

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\Setting;
use App\Models\User;
use App\Services\ExchangeRateSyncService;
use App\Services\MoneyFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Roadmap Phase 4: market guides hub + automatic FX rates.
 */
class InternationalGuidesAndFxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('market_live_tr', '1');
    }

    protected function guide(array $overrides = []): Guide
    {
        return Guide::create(array_merge([
            'title' => 'Turkey buying guide test',
            'slug' => 'turkey-guide-' . uniqid(),
            'category' => 'nrb_property',
            'market' => 'TR',
            'content' => '<p>Body</p>',
            'is_published' => true,
        ], $overrides));
    }

    public function test_turkey_guides_hub_lists_only_published_turkey_guides(): void
    {
        $tr = $this->guide(['title' => 'Istanbul Guide Visible']);
        $this->guide(['title' => 'Draft Turkey Guide', 'is_published' => false]);
        $this->guide(['title' => 'Dhaka Guide', 'market' => null]);

        $this->get('/turkey/guides')
            ->assertOk()
            ->assertSee('Istanbul Guide Visible')
            ->assertDontSee('Draft Turkey Guide')
            ->assertDontSee('Dhaka Guide')
            ->assertSee('"@type": "ItemList"', false)
            ->assertSee(route('guides.show', $tr->slug), false);

        $this->get('/en/turkey/guides')->assertOk()->assertSee('Guides: buying property in Turkey');
        $this->get('/turkey')->assertOk()->assertSee('Istanbul Guide Visible');
    }

    public function test_empty_guides_hub_is_noindex(): void
    {
        $this->get('/turkey/guides')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_publish_command_keeps_market_and_draft_status(): void
    {
        $this->artisan('guide:publish', ['--file' => 'content/guides/turkey-tapu-title-deed-verification-checklist-bangladeshi-buyers.json'])
            ->assertExitCode(0);

        $guide = Guide::where('slug', 'turkey-tapu-title-deed-verification-checklist-bangladeshi-buyers')->firstOrFail();
        $this->assertSame('TR', $guide->market);
        $this->assertFalse($guide->is_published, 'Draft guides stay unpublished until the owner reviews them');
    }

    public function test_admin_can_tag_a_guide_with_a_market(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guide = $this->guide(['market' => null, 'slug' => 'tag-me']);

        $this->actingAs($admin)->get(route('admin.guides.edit', $guide))->assertOk()->assertSee('/turkey/guides');
    }

    public function test_fx_sync_stores_bdt_rates(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response(['result' => 'success', 'rates' => ['USD' => 1, 'BDT' => 122.0, 'TRY' => 40.0, 'MYR' => 4.0]]),
        ]);

        $result = ExchangeRateSyncService::sync();

        $this->assertTrue($result['success']);
        $this->assertSame(122.0, MoneyFormatter::rateToBdt('USD'));
        $this->assertSame(3.05, MoneyFormatter::rateToBdt('TRY'));
        $this->assertSame(30.5, MoneyFormatter::rateToBdt('MYR'));
        $this->assertSame('open.er-api.com (auto)', Setting::get('fx_rates_source'));
    }

    public function test_fx_sync_keeps_old_rates_on_bad_response(): void
    {
        Setting::set('fx_rate_usd_bdt', '120');
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'error'], 500)]);

        $this->assertFalse(ExchangeRateSyncService::sync()['success']);
        $this->assertSame(120.0, MoneyFormatter::rateToBdt('USD'));
    }

    public function test_fx_cron_endpoint_respects_toggle(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'success', 'rates' => ['USD' => 1, 'BDT' => 121.0, 'TRY' => 40.0, 'MYR' => 4.0]])]);
        $key = env('CRON_SECRET', 'propertykoi_cron_secret_2026');

        $this->get('/api/cron/sync-fx?key=wrong')->assertForbidden();
        $this->get('/api/cron/sync-fx?key=' . $key)->assertOk()->assertJson(['status' => 'skipped']);

        Setting::set('fx_auto_sync', '1');
        $this->get('/api/cron/sync-fx?key=' . $key)->assertOk()->assertJson(['status' => 'success']);
        $this->assertSame(121.0, MoneyFormatter::rateToBdt('USD'));
    }

    public function test_admin_can_enable_auto_sync_and_sync_now(): void
    {
        Http::fake(['open.er-api.com/*' => Http::response(['result' => 'success', 'rates' => ['USD' => 1, 'BDT' => 123.0, 'TRY' => 41.0, 'MYR' => 4.1]])]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.international.markets.update'), ['live' => ['TR' => '1'], 'fx_auto_sync' => '1'])->assertRedirect();
        $this->assertTrue(ExchangeRateSyncService::isEnabled());

        $this->actingAs($admin)->post(route('admin.international.rates.sync'))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(123.0, MoneyFormatter::rateToBdt('USD'));
    }
}

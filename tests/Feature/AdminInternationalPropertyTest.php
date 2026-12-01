<?php

namespace Tests\Feature;

use App\Models\MarketFact;
use App\Models\Property;
use App\Models\Setting;
use App\Models\User;
use App\Services\MarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInternationalPropertyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'country' => 'TR',
            'currency' => 'USD',
            'title' => 'Sea View 2+1 Apartment in Beylikdüzü, Istanbul',
            'description' => 'Near metrobus.',
            'status' => 'live',
            'listing_kind' => 'apartment',
            'city' => 'Istanbul',
            'district' => 'Beylikdüzü',
            'city_side' => 'european',
            'room_format' => '2+1',
            'size_net_sqm' => 95,
            'size_gross_sqm' => 120,
            'price' => 245000,
            'completion_status' => 'ready',
            'title_deed_status' => 'ready',
            'has_installment' => '1',
            'installment_note' => '40% down, 24 months',
            'citizenship_eligible' => '0',
            'video_tour_available' => '1',
            'partner_type' => 'developer',
            'amenities_text' => 'Pool, Gym, Security',
            'nearby_text' => "Metrobus | 5\nAirport | 35",
        ], $overrides);
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs($this->admin)->get(route('admin.international.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.international.create'))->assertOk()->assertSee('রুম ফরম্যাট');
        $this->actingAs($this->admin)->get(route('admin.international.markets'))->assertOk();
    }

    public function test_admin_creates_and_updates_turkey_listing(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.international.store'), $this->payload())
            ->assertRedirect();

        $property = Property::inCountry('TR')->with('internationalDetail')->firstOrFail();
        $this->assertSame('USD', $property->currency);
        $this->assertSame('flat', $property->type);
        $this->assertSame('beylikduzu', \Illuminate\Support\Str::slug($property->sub_area));
        $this->assertSame(2, $property->internationalDetail->bedrooms, 'bedrooms derived from 2+1');
        $this->assertSame(['Pool', 'Gym', 'Security'], $property->internationalDetail->amenities);
        $this->assertSame(['label' => 'Metrobus', 'minutes' => 5], $property->internationalDetail->nearby[0]);
        $this->assertSame('$245,000', $property->formatted_price);
        $this->assertSame(0, Property::count(), 'Still invisible to BD default queries');

        $this->actingAs($this->admin)
            ->put(route('admin.international.update', $property), $this->payload(['price' => 410000, 'citizenship_eligible' => '1']))
            ->assertRedirect(route('admin.international.edit', $property));

        $property->refresh()->load('internationalDetail');
        $this->assertEquals(410000, $property->internationalDetail->price);
        $this->assertTrue($property->internationalDetail->citizenship_eligible);
    }

    public function test_admin_uploads_photos_and_first_becomes_cover(): void
    {
        $this->actingAs($this->admin)->post(route('admin.international.store'), $this->payload([
            'images' => [
                \Illuminate\Http\UploadedFile::fake()->image('living.jpg', 1200, 800),
                \Illuminate\Http\UploadedFile::fake()->image('kitchen.jpg', 1200, 800),
            ],
        ]))->assertRedirect();

        $property = Property::inCountry('TR')->with('media')->firstOrFail();
        $this->assertCount(2, $property->media);
        $this->assertSame(1, $property->media->where('is_cover', true)->count());

        foreach ($property->media as $media) {
            if (!str_starts_with($media->file_path, 'http')) {
                $this->assertFileExists(public_path($media->file_path));
                @unlink(public_path($media->file_path));
            }
        }
    }

    public function test_bd_admin_catalog_does_not_list_turkey_listing(): void
    {
        $this->actingAs($this->admin)->post(route('admin.international.store'), $this->payload(['title' => 'Unique Istanbul Admin Listing']));

        $this->actingAs($this->admin)->get(route('admin.properties.index'))->assertOk()->assertDontSee('Unique Istanbul Admin Listing');
        $this->actingAs($this->admin)->get(route('admin.international.index'))->assertOk()->assertSee('Unique Istanbul Admin Listing');
    }

    public function test_market_settings_toggle_live_rates_and_facts(): void
    {
        $this->assertFalse(MarketService::isLive('TR'));

        $this->actingAs($this->admin)->post(route('admin.international.markets.update'), [
            'live' => ['TR' => '1'],
            'whatsapp' => ['TR' => '+905551112233'],
            'rates' => ['USD' => '122.5', 'TRY' => '3.4', 'MYR' => ''],
        ])->assertRedirect();

        $this->assertTrue(MarketService::isLive('TR'));
        $this->assertFalse(MarketService::isLive('MY'));
        $this->assertSame('122.5', Setting::get('fx_rate_usd_bdt'));
        $this->assertNotEmpty(Setting::get('fx_rates_updated_at'));

        $this->actingAs($this->admin)->post(route('admin.international.facts.store'), [
            'country' => 'TR',
            'key' => 'citizenship_min_investment_usd',
            'value' => '400000',
            'value_type' => 'money',
            'currency' => 'USD',
            'source_url' => 'https://example.gov.tr/rule',
            'verified_at' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $this->assertSame('400000', MarketFact::valueFor('TR', 'citizenship_min_investment_usd'));

        $this->get('/turkey')->assertOk()->assertSee('USD 400,000');
    }

    public function test_non_admin_cannot_reach_international_admin(): void
    {
        $this->get(route('admin.international.index'))->assertRedirect();
        $this->post(route('admin.international.store'), $this->payload())->assertRedirect();
        $this->assertSame(0, Property::withoutCountryScope()->count());
    }
}

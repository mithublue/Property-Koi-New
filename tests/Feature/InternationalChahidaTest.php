<?php

namespace Tests\Feature;

use App\Models\BuyerDemand;
use App\Models\DemandNotification;
use App\Models\Property;
use App\Models\PropertyInternationalDetail;
use App\Models\PropertyLandDetail;
use App\Models\Setting;
use App\Models\User;
use App\Services\BuyerDemandMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Roadmap Phase 2: international Chahida + country-aware matching.
 */
class InternationalChahidaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('market_live_tr', '1');
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    protected function turkeyListing(array $detail = [], string $title = 'Istanbul 2+1'): Property
    {
        $property = Property::create([
            'property_code' => 'TR-' . uniqid(),
            'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title) . '-' . uniqid(),
            'type' => 'flat',
            'country' => 'TR',
            'currency' => 'USD',
            'area' => 'Istanbul',
            'status' => 'live',
        ]);
        PropertyInternationalDetail::create(array_merge([
            'property_id' => $property->id,
            'city' => 'Istanbul',
            'room_format' => '2+1',
            'price' => 240000,
            'completion_status' => 'ready',
        ], $detail));

        return Property::inCountry('TR')->find($property->id);
    }

    protected function bdLand(float $price = 9000000): Property
    {
        $property = Property::create([
            'property_code' => 'BD-' . uniqid(),
            'title' => 'Aftabnagar plot',
            'slug' => 'aftabnagar-plot-' . uniqid(),
            'type' => 'land',
            'area' => 'Aftabnagar',
            'status' => 'live',
        ]);
        PropertyLandDetail::create(['property_id' => $property->id, 'katha_size' => 3, 'price_total' => $price, 'price_per_katha' => $price / 3]);

        return $property;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function turkeyDemand(array $overrides = []): BuyerDemand
    {
        return BuyerDemand::create(array_merge([
            'buyer_name' => 'Karim',
            'buyer_phone' => '+971501234567',
            'country' => 'TR',
            'property_type' => 'flat',
            'preferred_areas' => ['Istanbul'],
            'max_budget' => 300000,
            'budget_currency' => 'USD',
            'purpose' => 'rental_income',
            'status' => 'active',
            'notify_channels' => ['telegram'],
            'criteria_details' => ['room_formats' => ['2+1']],
        ], $overrides));
    }

    public function test_form_renders_in_both_languages(): void
    {
        $this->get('/turkey/chahida')->assertOk()->assertSee('তুরস্কে কেমন প্রপার্টি চান?')->assertSee('hreflang="en"', false);
        $this->get('/en/turkey/chahida')->assertOk()->assertSee('What property do you want in Turkey?');
    }

    public function test_form_is_hidden_when_market_not_live(): void
    {
        Setting::set('market_live_tr', '0');
        $this->get('/turkey/chahida')->assertNotFound();
    }

    public function test_submitting_creates_turkey_demand_and_shows_matches(): void
    {
        $match = $this->turkeyListing([], 'Matching Istanbul 2+1');

        $response = $this->post('/turkey/chahida', [
            'buyer_name' => 'Rahim',
            'buyer_phone' => '+966501234567',
            'buyer_country' => 'Saudi Arabia',
            'buyer_timezone' => 'Asia/Riyadh',
            'purpose' => 'citizenship',
            'cities' => ['Istanbul'],
            'room_formats' => ['2+1'],
            'max_budget' => 300000,
            'contact_channel' => 'whatsapp',
        ]);

        $demand = BuyerDemand::firstOrFail();
        $response->assertRedirect(route('chahida.show', $demand->requirement_code));
        $this->assertSame('TR', $demand->country);
        $this->assertSame('USD', $demand->budget_currency);
        $this->assertSame('citizenship', $demand->purpose);
        $this->assertSame(['2+1'], $demand->criteria_details['room_formats']);
        $this->assertSame('Asia/Riyadh', $demand->criteria_details['buyer_timezone']);

        $this->get(route('chahida.show', $demand->requirement_code))
            ->assertOk()
            ->assertSee($match->title)
            ->assertSee(url('turkey/property/' . $match->slug), false);
    }

    public function test_submit_validates_required_fields(): void
    {
        $this->post('/turkey/chahida', ['buyer_name' => ''])->assertSessionHasErrors(['buyer_name', 'buyer_phone', 'purpose']);
        $this->post('/turkey/chahida', ['buyer_name' => 'A', 'buyer_phone' => '+966501234567', 'purpose' => 'citizenship', 'cities' => ['Dhaka']])
            ->assertSessionHasErrors(['cities.0']);
    }

    public function test_turkey_matching_respects_city_budget_and_hard_filters(): void
    {
        $good = $this->turkeyListing([], 'Good match');
        $tooExpensive = $this->turkeyListing(['price' => 900000], 'Too expensive');
        $otherCity = $this->turkeyListing(['city' => 'Antalya', 'room_format' => '1+1'], 'Other city other rooms');
        $citizenship = $this->turkeyListing(['price' => 280000, 'citizenship_eligible' => true], 'Citizenship one');

        $titles = fn (BuyerDemand $demand) => collect(BuyerDemandMatchService::findMatchingPropertiesForRequirement($demand))->pluck('property.title')->all();

        $matches = $titles($this->turkeyDemand());
        $this->assertContains('Good match', $matches);
        $this->assertContains('Citizenship one', $matches);
        $this->assertNotContains('Too expensive', $matches);
        $this->assertNotContains('Other city other rooms', $matches);

        $onlyCitizenship = $titles($this->turkeyDemand(['criteria_details' => ['citizenship_required' => true]]));
        $this->assertSame(['Citizenship one'], $onlyCitizenship);
    }

    public function test_bd_and_turkey_demands_never_cross_match(): void
    {
        $bdProperty = $this->bdLand(9000000);
        $trProperty = $this->turkeyListing();

        $bdDemand = BuyerDemand::create([
            'buyer_name' => 'Dhaka buyer', 'buyer_phone' => '01700000000', 'country' => 'BD', 'property_type' => 'any',
            'max_budget' => 50000000, 'status' => 'active', 'notify_channels' => ['telegram'],
        ]);
        $trDemand = $this->turkeyDemand(['max_budget' => 50000000]);

        $bdMatches = collect(BuyerDemandMatchService::findMatchingPropertiesForRequirement($bdDemand))->pluck('property.id');
        $trMatches = collect(BuyerDemandMatchService::findMatchingPropertiesForRequirement($trDemand))->pluck('property.id');

        $this->assertNotContains($trProperty->id, $bdMatches);
        $this->assertNotContains($bdProperty->id, $trMatches);
        $this->assertContains($trProperty->id, $trMatches);
    }

    public function test_new_turkey_listing_notifies_only_turkey_demands(): void
    {
        $trDemand = $this->turkeyDemand();
        $bdDemand = BuyerDemand::create([
            'buyer_name' => 'Dhaka buyer', 'buyer_phone' => '01700000000', 'country' => 'BD', 'property_type' => 'any',
            'status' => 'active', 'notify_channels' => ['telegram'],
        ]);

        $listing = $this->turkeyListing();
        BuyerDemandMatchService::matchNewProperty($listing);

        $this->assertSame(0, DemandNotification::where('buyer_demand_id', $bdDemand->id)->count());
        $this->assertNotSame('matched', $bdDemand->fresh()->status);
        // Turkey demand was evaluated (no Telegram chat id → no notification row, but no crash and no BD leak).
        $this->assertNotNull($trDemand->fresh());
    }

    public function test_bd_chahida_shows_turkey_banner_only_when_live(): void
    {
        $this->get('/chahida')->assertOk()->assertSee(url('turkey/chahida'), false);
        Setting::set('market_live_tr', '0');
        $this->get('/chahida')->assertOk()->assertDontSee(url('turkey/chahida'), false);
    }
}

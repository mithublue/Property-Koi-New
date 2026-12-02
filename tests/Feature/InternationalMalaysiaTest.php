<?php

namespace Tests\Feature;

use App\Models\BuyerDemand;
use App\Models\Property;
use App\Models\PropertyInternationalDetail;
use App\Models\Setting;
use App\Services\BuyerDemandMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Second market: Malaysia uses its own copy, RM, bedrooms + sqft, tenure, and state-based rules.
 */
class InternationalMalaysiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('market_live_my', '1');
    }

    protected function condo(array $detail = [], string $title = 'KLCC 2 Bed Condo'): Property
    {
        $property = Property::create([
            'property_code' => 'MY-' . uniqid(), 'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title) . '-' . uniqid(),
            'type' => 'flat', 'country' => 'MY', 'currency' => 'MYR', 'area' => 'Kuala Lumpur', 'status' => 'live',
        ]);
        PropertyInternationalDetail::create(array_merge([
            'property_id' => $property->id, 'city' => 'Kuala Lumpur', 'district' => 'KLCC', 'bedrooms' => 2, 'bathrooms' => 2,
            'size_sqft' => 1100, 'price' => 1500000, 'completion_status' => 'ready', 'tenure' => 'freehold',
        ], $detail));

        return Property::inCountry('MY')->find($property->id);
    }

    public function test_hub_uses_malaysia_copy_and_filters(): void
    {
        $condo = $this->condo();

        $this->get('/malaysia')
            ->assertOk()
            ->assertSee('মালয়েশিয়ায় ফ্ল্যাট ও প্রপার্টি')
            ->assertSee('বুমিপুত্র')
            ->assertSee('name="beds"', false)
            ->assertDontSee('name="rooms"', false)
            ->assertDontSee('name="citizenship"', false)
            ->assertSee('RM1,000,000')
            ->assertSee($condo->title)
            ->assertDontSee('টাপু');

        $this->get('/en/malaysia')->assertOk()->assertSee('Can a Bangladeshi buy property in Malaysia?');
        $this->get('/malaysia?beds=3')->assertOk()->assertDontSee($condo->title);
        $this->get('/malaysia/kuala-lumpur')->assertOk()->assertSee($condo->title);
    }

    public function test_listing_shows_sqft_tenure_and_rm_price(): void
    {
        $condo = $this->condo(['tenure' => 'leasehold', 'lease_years' => 99]);

        $this->get('/malaysia/property/' . $condo->slug)
            ->assertOk()
            ->assertSee('RM 1,500,000')
            ->assertSee('1,100 sqft')
            ->assertSee('লিজহোল্ড')
            ->assertSee('99 বছর')
            ->assertSee('বিদেশি হিসেবে কি এই প্রপার্টি কেনা যাবে?')
            ->assertSee('"priceCurrency": "MYR"', false)
            ->assertDontSee('নাগরিকত্বের আবেদন');
    }

    public function test_malaysia_chahida_uses_rm_and_bedrooms(): void
    {
        $match = $this->condo();

        $this->get('/malaysia/chahida')->assertOk()->assertSee('(MYR)')->assertSee('name="bedrooms[]"', false)->assertDontSee('citizenship_required');

        $this->post('/malaysia/chahida', [
            'buyer_name' => 'Salma', 'buyer_phone' => '+60123456789', 'purpose' => 'study',
            'cities' => ['Kuala Lumpur'], 'bedrooms' => [2], 'max_budget' => 2000000,
        ])->assertRedirect();

        $demand = BuyerDemand::firstOrFail();
        $this->assertSame('MY', $demand->country);
        $this->assertSame('MYR', $demand->budget_currency);
        $this->assertSame([2], $demand->criteria_details['bedrooms']);

        $titles = collect(BuyerDemandMatchService::findMatchingPropertiesForRequirement($demand))->pluck('property.id');
        $this->assertContains($match->id, $titles);
    }

    public function test_live_markets_show_in_nav_calculators_and_chahida(): void
    {
        Setting::set('market_live_tr', '0');

        $home = $this->get('/')->assertOk();
        $home->assertSee('মালয়েশিয়ায় প্রপার্টি')->assertDontSee('তুরস্কে প্রপার্টি');

        $this->get(route('calculators.index'))->assertOk()->assertSee('মালয়েশিয়ায় মোট খরচ ক্যালকুলেটর')->assertSee('/malaysia/cost-calculator', false);
        $this->get(route('chahida.index'))->assertOk()->assertSee('/malaysia/chahida', false)->assertDontSee('/turkey/chahida', false);
    }

    public function test_market_pages_use_market_menu_instead_of_bd_menu(): void
    {
        $this->get('/malaysia')->assertOk()
            ->assertSee('সব মিলিয়ে খরচ কত পড়বে?')
            ->assertSee('/malaysia/guides', false)
            ->assertSee('কুয়ালালামপুর')
            ->assertSee('বাংলাদেশের প্রপার্টিতে ফিরুন')
            ->assertDontSee(route('calculators.registration'), false);

        $this->get('/en/malaysia/cost-calculator')->assertOk()->assertSee('What will it cost in total?');
        $this->get('/')->assertOk()->assertDontSee('সব মিলিয়ে খরচ কত পড়বে?')->assertSee(route('calculators.registration'), false);
    }

    public function test_country_switcher_shows_live_markets_and_admin_previews(): void
    {
        Setting::set('market_live_tr', '0');

        $this->get('/')->assertOk()->assertSee('কোথায় কিনতে চান?')->assertSee(url('malaysia'), false)->assertDontSee(url('turkey'), false);

        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/')->assertOk()->assertSee(url('turkey'), false)->assertSee('প্রিভিউ');
    }

    public function test_chahida_is_step_by_step(): void
    {
        $this->get('/malaysia/chahida')->assertOk()
            ->assertSee('মালয়েশিয়ায় কেন কিনতে চাইছেন?')
            ->assertSee('শুরু করি')
            ->assertSee('name="purpose"', false)
            ->assertSee('name="purchase_timeline"', false);
    }
}

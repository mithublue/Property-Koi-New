<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyInternationalDetail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Roadmap Phase 1 (Turkey): public hub, city, listing pages, URL-based language and inquiries.
 */
class InternationalTurkeyPagesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /**
     * @param  array<string, mixed>  $detailOverrides
     */
    protected function makeTurkeyListing(array $detailOverrides = [], string $title = 'Sea View 2+1 in Beylikduzu'): Property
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
            'description' => 'Walking distance to metrobus.',
            'created_by_user_id' => $this->admin->id,
        ]);

        PropertyInternationalDetail::create(array_merge([
            'property_id' => $property->id,
            'listing_kind' => 'apartment',
            'city' => 'Istanbul',
            'district' => 'Beylikduzu',
            'city_side' => 'european',
            'room_format' => '2+1',
            'size_net_sqm' => 95,
            'size_gross_sqm' => 120,
            'price' => 245000,
            'completion_status' => 'ready',
            'has_installment' => true,
            'installment_note' => '40% down, 24 months',
            'partner_type' => 'developer',
        ], $detailOverrides));

        return Property::inCountry('TR')->find($property->id);
    }

    protected function goLive(): void
    {
        Setting::set('market_live_tr', '1');
    }

    public function test_market_pages_are_hidden_until_live_but_admin_can_preview(): void
    {
        $listing = $this->makeTurkeyListing();

        $this->get('/turkey')->assertNotFound();
        $this->get('/turkey/property/' . $listing->slug)->assertNotFound();

        $this->actingAs($this->admin)->get('/turkey')
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertSee($listing->title);
    }

    public function test_hub_city_and_listing_pages_render_with_seo_tags(): void
    {
        $this->goLive();
        $listing = $this->makeTurkeyListing();

        $this->get('/turkey')
            ->assertOk()
            ->assertSee($listing->title)
            ->assertSee('hreflang="en" href="' . url('en/turkey') . '"', false)
            ->assertSee('hreflang="x-default" href="' . url('turkey') . '"', false)
            ->assertSee('"@type": "FAQPage"', false)
            ->assertSee('বাংলাদেশি হিসেবে কি তুরস্কে প্রপার্টি কেনা যায়?');

        $this->get('/turkey/istanbul')->assertOk()->assertSee($listing->title);
        $this->get('/turkey/antalya')->assertOk()->assertDontSee($listing->title);
        $this->get('/turkey/not-a-city')->assertNotFound();

        $this->get('/turkey/property/' . $listing->slug)
            ->assertOk()
            ->assertSee('$245,000')
            ->assertSee('২ বেডরুম + ১ লিভিং')
            ->assertSee('"priceCurrency": "USD"', false)
            ->assertSee('rel="canonical" href="' . url('turkey/property/' . $listing->slug) . '"', false);
    }

    public function test_english_url_renders_english_and_does_not_change_saved_language(): void
    {
        $this->goLive();
        $listing = $this->makeTurkeyListing();

        $this->get('/en/turkey')
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Can a Bangladeshi buy property in Turkey?')
            ->assertSee('rel="canonical" href="' . url('en/turkey') . '"', false);

        $this->get('/en/turkey/property/' . $listing->slug)
            ->assertOk()
            ->assertSee('2 bedrooms + 1 living room');

        $this->get('/turkey')->assertOk()->assertSee('<html lang="bn"', false);
    }

    public function test_filtered_hub_is_noindex_and_thin_hub_is_noindex(): void
    {
        $this->goLive();
        $this->makeTurkeyListing();

        $this->get('/turkey')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);

        foreach (range(1, 6) as $i) {
            $this->makeTurkeyListing([], "Listing number {$i} in Istanbul");
        }

        $this->get('/turkey')->assertOk()->assertSee('<meta name="robots" content="index, follow', false);
        $this->get('/turkey?rooms=2%2B1')->assertOk()->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_filters_work(): void
    {
        $this->goLive();
        $cheap = $this->makeTurkeyListing(['price' => 150000, 'room_format' => '1+1'], 'Cheap 1+1 Esenyurt');
        $citizenship = $this->makeTurkeyListing(['price' => 450000, 'citizenship_eligible' => true, 'room_format' => '3+1'], 'Citizenship 3+1 Basaksehir');

        $this->get('/turkey?rooms=1%2B1')->assertSee($cheap->title)->assertDontSee($citizenship->title);
        $this->get('/turkey?citizenship=1')->assertSee($citizenship->title)->assertDontSee($cheap->title);
        $this->get('/turkey?max_price=200000')->assertSee($cheap->title)->assertDontSee($citizenship->title);
    }

    public function test_sitemap_lists_turkey_pages_only_when_live(): void
    {
        $listing = $this->makeTurkeyListing();

        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/turkey', false);

        $this->goLive();
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>' . url('turkey') . '</loc>', false)
            ->assertSee('<loc>' . url('en/turkey/istanbul') . '</loc>', false)
            ->assertSee('<loc>' . url('turkey/property/' . $listing->slug) . '</loc>', false)
            ->assertSee('hreflang="en" href="' . url('en/turkey/property/' . $listing->slug) . '"', false)
            ->assertDontSee(url('turkey/antalya'), false);
    }

    public function test_inquiry_creates_lead_with_utc_time(): void
    {
        $this->goLive();
        $listing = $this->makeTurkeyListing();

        $this->postJson('/turkey/property/' . $listing->slug . '/inquiry', [
            'buyer_name' => 'Rahim',
            'buyer_phone' => '+966501234567',
            'buyer_country' => 'Saudi Arabia',
            'buyer_timezone' => 'Asia/Riyadh',
            'purpose' => 'citizenship',
            'contact_channel' => 'whatsapp',
            'enquiry_type' => 'visit_request',
            'preferred_call_local' => '2026-12-10T20:00',
        ])->assertOk()->assertJson(['success' => true]);

        $lead = Lead::firstOrFail();
        $this->assertSame($listing->id, $lead->property_id);
        $this->assertSame('intl_tr', $lead->source_channel);
        $this->assertSame('citizenship', $lead->purpose);
        $this->assertSame('2026-12-10 17:00:00', $lead->preferred_call_at->format('Y-m-d H:i:s'));
    }

    public function test_inquiry_validates_required_fields(): void
    {
        $this->goLive();
        $listing = $this->makeTurkeyListing();

        $this->postJson('/turkey/property/' . $listing->slug . '/inquiry', ['buyer_name' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['buyer_name', 'buyer_phone']);
    }

    public function test_turkey_listing_stays_off_bd_pages_and_bd_pages_unchanged(): void
    {
        $this->goLive();
        $listing = $this->makeTurkeyListing();

        $this->get('/properties')->assertOk()->assertDontSee($listing->title);
        $this->get('/property/' . $listing->slug)->assertNotFound();
        $this->get('/')->assertOk()->assertSee('aria-label="Turkey"', false)->assertSee(url('turkey'), false);
    }
}

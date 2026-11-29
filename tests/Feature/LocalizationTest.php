<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyFlatDetail;
use App\Models\User;
use App\Services\LocalizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_bengali_for_bangladesh_or_local_visitors()
    {
        // Without geo headers, it defaults to Bengali (bn)
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $this->assertEquals('bn', app()->getLocale());

        // With explicit Bangladesh geo header
        $response = $this->withHeaders(['CF-IPCountry' => 'BD'])->get(route('home'));
        $response->assertStatus(200);
        $this->assertEquals('bn', app()->getLocale());
    }

    public function test_international_visitor_defaults_to_english()
    {
        // Visitor from US
        $response = $this->withHeaders(['CF-IPCountry' => 'US'])->get(route('home'));
        $response->assertStatus(200);
        $this->assertEquals('en', app()->getLocale());

        // Visitor from UK
        $response = $this->withHeaders(['CF-IPCountry' => 'GB'])->get(route('home'));
        $response->assertStatus(200);
        $this->assertEquals('en', app()->getLocale());

        // Visitor from UAE (Middle East NRB)
        $response = $this->withHeaders(['CF-IPCountry' => 'AE'])->get(route('home'));
        $response->assertStatus(200);
        $this->assertEquals('en', app()->getLocale());
    }

    public function test_user_can_explicitly_switch_locale_via_route()
    {
        $response = $this->get(route('locale.switch', 'en'));

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'en');
        $response->assertPlainCookie('propertykoi_locale', 'en');
    }

    public function test_user_cookie_overrides_geographic_location()
    {
        // Even if visitor is physically in BD, choosing English persists via unencrypted cookie
        $response = $this->withHeaders(['CF-IPCountry' => 'BD'])
            ->withUnencryptedCookie('propertykoi_locale', 'en')
            ->get(route('home'));

        $response->assertStatus(200);
        $this->assertEquals('en', app()->getLocale());

        // Even if visitor is physically outside BD, choosing Bengali persists via unencrypted cookie
        $response = $this->withHeaders(['CF-IPCountry' => 'US'])
            ->withUnencryptedCookie('propertykoi_locale', 'bn')
            ->get(route('home'));

        $response->assertStatus(200);
        $this->assertEquals('bn', app()->getLocale());
    }

    public function test_api_endpoint_allows_setting_locale()
    {
        $response = $this->postJson(route('api.locale.set'), [
            'locale' => 'en',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'locale'  => 'en',
        ]);
        $response->assertPlainCookie('propertykoi_locale', 'en');

        // Test invalid / unsupported locale
        $invalidResponse = $this->postJson(route('api.locale.set'), [
            'locale' => 'fr_unknown',
        ]);
        $invalidResponse->assertStatus(422);
        $invalidResponse->assertJson(['success' => false]);
    }

    public function test_navigation_and_ui_elements_render_in_english_when_en_selected()
    {
        $response = $this->withUnencryptedCookie('propertykoi_locale', 'en')->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('lang="en"', false);
        $response->assertSee('Properties');
        $response->assertSee('Guides');
        $response->assertSee('Calculators');
        $response->assertSee('Valuation');
        $response->assertSee('Shortlist');
    }

    public function test_property_formatted_price_and_type_label_adapt_to_locale()
    {
        $user = User::factory()->create();

        $property = Property::create([
            'property_code'      => 'PK-TEST-LOC',
            'title'              => 'টেস্ট ফ্ল্যাট',
            'slug'               => 'test-flat-loc',
            'type'               => 'flat',
            'area'               => 'Gulshan',
            'status'             => 'live',
            'is_approved'        => true,
            'created_by_user_id' => $user->id,
        ]);

        PropertyFlatDetail::create([
            'property_id' => $property->id,
            'price_total' => 25000000, // 2.5 Crore
            'price_per_sqft' => 13513,
            'flat_size_sqft' => 1850,
            'bedrooms' => 3,
            'bathrooms' => 3,
        ]);

        // Bengali Locale
        app()->setLocale('bn');
        $this->assertEquals('ফ্ল্যাট', $property->type_label);
        $this->assertStringContainsString('কোটি', $property->formatted_price);

        // English Locale
        app()->setLocale('en');
        $this->assertEquals('Flat', $property->type_label);
        $this->assertStringContainsString('Crore', $property->formatted_price);
        $this->assertEquals('2.5', Property::toBnNumber('2.5'));

        // Reset
        app()->setLocale('bn');
    }
}

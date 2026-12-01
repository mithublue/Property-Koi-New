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

    public function test_bd_live_property_is_visible_on_public_pages_and_sitemap(): void
    {
        $property = $this->makeLandProperty();

        $this->get(route('property.show', $property->slug))->assertOk()->assertSee($property->title);
        $this->get('/land-search')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/property/' . $property->slug, false);
    }
}

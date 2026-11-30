<?php

namespace Tests\Feature;

use App\Models\BuyerDemand;
use App\Models\Setting;
use App\Models\User;
use App\Services\DemandParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChahidaVoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('adm_max_demands_per_user', 3);
    }

    public function test_chahida_page_offers_both_voice_and_form_modes(): void
    {
        $response = $this->get(route('chahida.index'));
        $response->assertStatus(200);
        $response->assertSee('মুখে বলে চাহিদা দিন');
        $response->assertSee('বিস্তারিত ফর্ম পূরণ করুন');
        $response->assertSee(route('chahida.voice-store'), false);
    }

    public function test_demand_parser_extracts_bengali_and_english_criteria(): void
    {
        $parsedLand = DemandParserService::parse(
            'আফতাবনগর ই ব্লকে ৩ থেকে ৫ কাঠার দক্ষিণমুখী কর্নার প্লট খুঁজছি, বাজেট ১ থেকে দেড় কোটি, অন্তত ৩০ ফিট রাস্তা লাগবে, জরুরি কিনব।'
        );

        $this->assertEquals('land', $parsedLand['property_type']);
        $this->assertContains('Aftabnagar', $parsedLand['preferred_areas']);
        $this->assertContains('South', $parsedLand['preferred_facings']);
        $this->assertEquals(30, $parsedLand['min_road_width_ft']);
        $this->assertEquals(3.0, $parsedLand['min_size']);
        $this->assertEquals(5.0, $parsedLand['max_size']);
        $this->assertEquals(10000000.0, $parsedLand['min_budget']);
        $this->assertEquals(15000000.0, $parsedLand['max_budget']);
        $this->assertEquals('immediately', $parsedLand['purchase_timeline']);
        $this->assertEquals('corner', $parsedLand['criteria_details']['corner_plot'] ?? null);

        $parsedFlat = DemandParserService::parse(
            'Looking for a 1400 sqft 3 bed ready flat in Bashundhara Block C within 80 lakh to 1.2 crore with parking.'
        );

        $this->assertEquals('flat', $parsedFlat['property_type']);
        $this->assertContains('Bashundhara R/A', $parsedFlat['preferred_areas']);
        $this->assertContains('C', $parsedFlat['preferred_blocks']);
        $this->assertEquals(8000000.0, $parsedFlat['min_budget']);
        $this->assertEquals(12000000.0, $parsedFlat['max_budget']);
        $this->assertEquals('3', $parsedFlat['criteria_details']['bed_count'] ?? null);
        $this->assertEquals('yes', $parsedFlat['criteria_details']['parking_needed'] ?? null);
        $this->assertEquals('ready', $parsedFlat['criteria_details']['handover_status'] ?? null);
    }

    public function test_voice_chahida_submission_converts_and_saves_fillable_buyer_demand_with_multiple_clips(): void
    {
        Storage::fake('local');

        $clip1 = UploadedFile::fake()->create('demand_part1.webm', 256, 'audio/webm');
        $clip2 = UploadedFile::fake()->create('demand_part2.webm', 256, 'audio/webm');

        $res = $this->postJson(route('chahida.voice-store'), [
            'buyer_name'   => 'তানভীর আহমেদ',
            'buyer_phone'  => '০১৭১১১২২৩৩৪',
            'buyer_email'  => 'tanvir@example.com',
            'voice_note'   => 'বসুন্ধরা ডি ব্লকে ৪ কাঠার প্লট খুঁজছি, বাজেট ২ কোটি, ৪০ ফিট রাস্তা।',
            'secs'         => 25,
            'audio'        => $clip1,
            'extra_audios' => [$clip2],
            'extra_secs'   => [18],
        ]);

        $res->assertStatus(200);
        $res->assertJson(['ok' => true]);

        $code = $res->json('code');
        $demand = BuyerDemand::where('requirement_code', $code)->first();

        $this->assertNotNull($demand);
        $this->assertEquals('01711122334', $demand->buyer_phone);
        $this->assertEquals('land', $demand->property_type);
        $this->assertContains('Bashundhara R/A', $demand->preferred_areas);
        $this->assertContains('D', $demand->preferred_blocks);
        $this->assertEquals(4.0, (float) $demand->min_size);
        $this->assertEquals(40, $demand->min_road_width_ft);
        $this->assertEquals(25, $demand->voice_duration_sec);
        $this->assertNotNull($demand->voice_audio_path);
        Storage::disk('local')->assertExists($demand->voice_audio_path);

        $extraClips = $demand->criteria_details['voice_clips'] ?? [];
        $this->assertCount(1, $extraClips);
        Storage::disk('local')->assertExists($extraClips[0]['path']);

        // Admin can stream both voice clips
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.demands.voice', ['demand' => $demand->id, 'clip' => 0]))->assertStatus(200);
        $this->actingAs($admin)->get(route('admin.demands.voice', ['demand' => $demand->id, 'clip' => 1]))->assertStatus(200);
    }
}

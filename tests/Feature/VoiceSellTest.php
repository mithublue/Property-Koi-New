<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\SellerVoiceSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoiceSellTest extends TestCase
{
    use RefreshDatabase;

    public function test_voice_sell_page_renders_with_schema_and_bilingual_support()
    {
        // Bengali default
        $bnResponse = $this->get(route('voice-sell.index'));
        $bnResponse->assertStatus(200);
        $bnResponse->assertSee('সহজে প্রপার্টি বিক্রয় করুন');
        $bnResponse->assertSee('value="land"', false);
        $bnResponse->assertSee('value="flat"', false);
        $bnResponse->assertSee('value="building"', false);
        $bnResponse->assertSee('value="commercial"', false);
        $bnResponse->assertSee('"@type": "FAQPage"', false);
        $bnResponse->assertSee('"@type": "Service"', false);

        // English mode (for NRBs / International sellers)
        $enResponse = $this->withUnencryptedCookie('propertykoi_locale', 'en')
            ->get(route('voice-sell.index'));
        $enResponse->assertStatus(200);
        $enResponse->assertSee('Without Long Forms');
        $enResponse->assertSee('PropertyKoi Listing Preview');
    }

    public function test_navigation_menu_has_calculators_submenu_voice_sell_single_login_and_no_standalone_valuation()
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);

        // New Property Bikroy menu item present
        $response->assertSee(route('voice-sell.index'));
        $response->assertSeeText('প্রপার্টি বিক্রয়');

        // Calculators dropdown includes all 4 tools
        $response->assertSee(route('calculators.registration'));
        $response->assertSee(route('calculators.rajuk-far'));
        $response->assertSee(route('calculators.land-share'));
        $response->assertSee(route('valuation.index'));
        $response->assertSee(route('calculators.index'));

        // Single login button (no separate register button in header nav)
        $response->assertSee(route('login'));
        $response->assertDontSee(route('register'));
    }

    public function test_seller_can_submit_voice_audio_with_bengali_digits_and_phone_normalization()
    {
        Storage::fake('local');

        $audio = UploadedFile::fake()->create('seller_voice.webm', 512, 'audio/webm');

        $response = $this->postJson(route('voice-sell.store'), [
            'property_type'   => 'flat',
            'seller_name'     => 'করিম উদ্দিন',
            'whatsapp_number' => '০১৭১১১২২৩৩৪',
            'email'           => 'karim@example.com',
            'secs'            => 95,
            'media_count'     => 0,
            'agree'           => '1',
            'audio'           => $audio,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['ok' => true]);
        $ref = $response->json('ref');
        $this->assertStringStartsWith('PK-V-', $ref);

        $sub = SellerVoiceSubmission::where('reference_code', $ref)->first();
        $this->assertNotNull($sub);
        $this->assertEquals('flat', $sub->property_type);
        $this->assertEquals('+8801711122334', $sub->whatsapp_number);
        $this->assertEquals(95, $sub->voice_duration_sec);
        $this->assertNotNull($sub->finalized_at);
        Storage::disk('local')->assertExists($sub->voice_audio_path);
    }

    public function test_two_phase_media_upload_and_finalize_works_with_token_verification()
    {
        Storage::fake('local');

        $initRes = $this->postJson(route('voice-sell.store'), [
            'property_type'   => 'land',
            'seller_name'     => 'রফিকুল ইসলাম',
            'whatsapp_number' => '1811223344',
            'text_note'       => 'আফতাবনগর ই ব্লকে ৫ কাঠা জমি জরুরি বিক্রি হবে।',
            'media_count'     => 1,
            'agree'           => '1',
        ]);

        $initRes->assertStatus(200);
        $ref   = $initRes->json('ref');
        $token = $initRes->json('t');

        $sub = SellerVoiceSubmission::where('reference_code', $ref)->first();
        $this->assertNull($sub->finalized_at);

        // Wrong token rejected
        $badMedia = $this->postJson(route('voice-sell.media'), [
            'ref'  => $ref,
            't'    => 'invalid_token',
            'kind' => 'photo',
            'file' => UploadedFile::fake()->image('plot.jpg', 800, 600),
        ]);
        $badMedia->assertStatus(403);

        // Valid upload succeeds
        $photoRes = $this->postJson(route('voice-sell.media'), [
            'ref'  => $ref,
            't'    => $token,
            'kind' => 'photo',
            'file' => UploadedFile::fake()->image('deed_scan.jpg', 800, 600),
        ]);
        $photoRes->assertStatus(200);
        $photoRes->assertJson(['ok' => true, 'count' => 1]);

        // Finalize marks finalized_at
        $finRes = $this->postJson(route('voice-sell.finish'), [
            'ref' => $ref,
            't'   => $token,
        ]);
        $finRes->assertStatus(200);

        $sub->refresh();
        $this->assertNotNull($sub->finalized_at);
        $this->assertCount(1, $sub->media_files);
        Storage::disk('local')->assertExists($sub->media_files[0]['path']);
    }

    public function test_honeypot_silently_ignores_bot_and_validation_catches_incomplete_data()
    {
        // Bot triggers honeypot -> 200 noop without DB write
        $botRes = $this->postJson(route('voice-sell.store'), [
            'seller_name'     => 'Spam Bot',
            'whatsapp_number' => '01711000000',
            'website'         => 'http://spam.example.com',
            'agree'           => '1',
        ]);
        $botRes->assertStatus(200);
        $botRes->assertJson(['ok' => true, 'ref' => 'PK-V-00000']);
        $this->assertEquals(0, SellerVoiceSubmission::count());

        // Missing voice, note & media -> 422
        $emptyRes = $this->postJson(route('voice-sell.store'), [
            'seller_name'     => 'Valid Seller',
            'whatsapp_number' => '01711998877',
            'agree'           => '1',
        ]);
        $emptyRes->assertStatus(422);
        $emptyRes->assertJson(['ok' => false, 'field' => 'voice']);

        // Missing consent -> 422
        $noAgreeRes = $this->postJson(route('voice-sell.store'), [
            'seller_name'     => 'Valid Seller',
            'whatsapp_number' => '01711998877',
            'text_note'       => 'বসুন্ধরা ব্লক সি তে ২৪০০ স্কয়ারফিট ফ্ল্যাট বিক্রি।',
        ]);
        $noAgreeRes->assertStatus(422);
        $noAgreeRes->assertJson(['ok' => false, 'field' => 'agree']);
    }

    public function test_admin_can_view_voice_inbox_stream_audio_and_convert_to_property_form()
    {
        Storage::fake('local');

        $audioPath = Storage::disk('local')->putFile('voice-submissions/PK-V-77777', UploadedFile::fake()->create('note.webm', 100));

        $sub = SellerVoiceSubmission::create([
            'reference_code'     => 'PK-V-77777',
            'upload_token'       => 'tok_77777',
            'property_type'      => 'land',
            'seller_name'        => 'হাজী আব্দুল করিম',
            'whatsapp_number'    => '+8801712345678',
            'voice_audio_path'   => $audioPath,
            'voice_duration_sec' => 65,
            'text_note'          => 'বসুন্ধরায় ৪ কাঠার প্লট বিক্রি।',
            'status'             => 'new',
            'finalized_at'       => now(),
        ]);

        $regularUser = User::factory()->create(['role' => 'buyer']);
        $this->actingAs($regularUser)
            ->get(route('admin.voice-submissions.index'))
            ->assertRedirect();

        $admin = User::factory()->create(['role' => 'admin']);

        // View inbox
        $inbox = $this->actingAs($admin)->get(route('admin.voice-submissions.index'));
        $inbox->assertStatus(200);
        $inbox->assertSee('PK-V-77777');
        $inbox->assertSee('হাজী আব্দুল করিম');

        // Stream audio
        $stream = $this->actingAs($admin)->get(route('admin.voice-submissions.stream', ['submission' => $sub->id, 'type' => 'audio']));
        $stream->assertStatus(200);

        // Convert to Property form redirects cleanly & opens pre-filled form
        $convert = $this->actingAs($admin)->get(route('admin.voice-submissions.convert', $sub->id));
        $convert->assertRedirect(route('property.create', ['from_voice' => $sub->id, 'role' => 'owner']));

        $form = $this->actingAs($admin)->get(route('property.create', ['from_voice' => $sub->id, 'role' => 'owner']));
        $form->assertStatus(200);
        $form->assertSee('ভয়েস সেলার থেকে কনভার্ট');
        $form->assertSee('PK-V-77777');

        // Submitting property with from_voice_id links and marks submission converted
        $storeRes = $this->actingAs($admin)->postJson(route('property.store'), [
            'from_voice_id' => $sub->id,
            'property_type' => 'land',
            'title'         => 'বসুন্ধরায় ৪ কাঠার আবাসিক প্লট বিক্রয়',
            'area'          => 'Bashundhara R/A',
            'block'         => 'C',
            'size'          => 4.0,
            'asking_price'  => 60000000,
            'owner_name'    => 'হাজী আব্দুল করিম',
            'owner_phone'   => '01712345678',
        ]);
        $storeRes->assertStatus(200);

        $sub->refresh();
        $this->assertEquals('converted', $sub->status);
        $this->assertNotNull($sub->converted_property_id);
        $this->assertDatabaseHas('properties', [
            'id'    => $sub->converted_property_id,
            'title' => 'বসুন্ধরায় ৪ কাঠার আবাসিক প্লট বিক্রয়',
        ]);
    }

    public function test_seller_can_submit_multiple_voice_audio_clips()
    {
        Storage::fake('local');

        $clip1 = UploadedFile::fake()->create('clip_1.webm', 256, 'audio/webm');
        $clip2 = UploadedFile::fake()->create('clip_2.webm', 256, 'audio/webm');

        $initRes = $this->postJson(route('voice-sell.store'), [
            'property_type'   => 'land',
            'seller_name'     => 'জামাল উদ্দিন',
            'whatsapp_number' => '1711001122',
            'secs'            => 35,
            'media_count'     => 1,
            'agree'           => '1',
            'audio'           => $clip1,
        ]);

        $initRes->assertStatus(200);
        $ref   = $initRes->json('ref');
        $token = $initRes->json('t');

        $extraAudioRes = $this->postJson(route('voice-sell.media'), [
            'ref'      => $ref,
            't'        => $token,
            'kind'     => 'audio',
            'duration' => 42,
            'file'     => $clip2,
        ]);
        $extraAudioRes->assertStatus(200);
        $extraAudioRes->assertJson(['ok' => true, 'count' => 1]);

        $this->postJson(route('voice-sell.finish'), [
            'ref' => $ref,
            't'   => $token,
        ])->assertStatus(200);

        $sub = SellerVoiceSubmission::where('reference_code', $ref)->first();
        $this->assertNotNull($sub->voice_audio_path);
        $this->assertCount(1, $sub->media_files);
        $this->assertEquals('audio', $sub->media_files[0]['kind']);
        $this->assertEquals(42, $sub->media_files[0]['duration']);
        Storage::disk('local')->assertExists($sub->voice_audio_path);
        Storage::disk('local')->assertExists($sub->media_files[0]['path']);
    }
}

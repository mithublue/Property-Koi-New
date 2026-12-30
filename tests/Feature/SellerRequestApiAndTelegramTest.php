<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\SellerVoiceSubmission;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerRequestApiAndTelegramTest extends TestCase
{
    use RefreshDatabase;

    protected string $apiKey = 'test_seller_api_key_2026';

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('adm_api_secret_key', $this->apiKey);
    }

    public function test_seller_voice_submission_sends_unique_telegram_notification_with_admin_link(): void
    {
        Storage::fake('local');
        Setting::set('adm_telegram_bot_token', 'fake-bot-token');
        Setting::set('adm_telegram_admin_chat_id', '6891457989');
        Setting::set('adm_auto_approve_properties', 'yes');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 101]], 200),
        ]);

        $response = $this->postJson(route('voice-sell.store'), [
            'property_type'   => 'land',
            'seller_name'     => 'তারেক রহমান',
            'whatsapp_number' => '01711556677',
            'secs'            => 75,
            'text_note'       => 'আফতাবনগর এফ ব্লকে ৩ কাঠা জমি বিক্রি হবে।',
            'media_count'     => 0,
            'agree'           => '1',
            'audio'           => UploadedFile::fake()->create('voice.webm', 256, 'audio/webm'),
        ]);

        $response->assertStatus(200);
        $ref = $response->json('ref');
        $sub = SellerVoiceSubmission::where('reference_code', $ref)->firstOrFail();

        $expectedAdminUrl = route('admin.voice-submissions.show', $sub->id);

        Http::assertSent(function ($request) use ($ref, $expectedAdminUrl) {
            if (!str_contains($request->url(), 'api.telegram.org/botfake-bot-token/sendMessage')) {
                return false;
            }
            $text = (string) ($request['text'] ?? '');
            return str_contains($text, 'নতুন সেলার প্রপার্টি রিকোয়েস্ট')
                && str_contains($text, $ref)
                && str_contains($text, $expectedAdminUrl)
                && str_contains($text, 'তারেক রহমান')
                && str_contains($text, '1টি ক্লিপ (মোট 01:15)');
        });
    }

    public function test_admin_can_open_direct_single_request_admin_link(): void
    {
        $sub = SellerVoiceSubmission::create([
            'reference_code'  => 'PK-V-88112',
            'upload_token'    => 'tok_88112',
            'property_type'   => 'flat',
            'seller_name'     => 'সালমা বেগম',
            'whatsapp_number' => '+8801811990011',
            'ai_summary'      => 'বসুন্ধরা ডি ব্লকে ১৬০০ বর্গফুট ৩ বেডের রেডি ফ্ল্যাট।',
            'status'          => 'new',
            'finalized_at'    => now(),
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $res = $this->actingAs($admin)->get(route('admin.voice-submissions.show', $sub->id));
        $res->assertStatus(200);
        $res->assertSee('PK-V-88112');
        $res->assertSee('সালমা বেগম');
        $res->assertSee('সরাসরি সেলার প্রপার্টি রিকোয়েস্ট');
        $res->assertSee('বসুন্ধরা ডি ব্লকে ১৬০০ বর্গফুট ৩ বেডের রেডি ফ্ল্যাট।');
    }

    public function test_seller_requests_crud_api_requires_auth_and_supports_single_and_bulk_operations(): void
    {
        Storage::fake('local');

        $this->getJson('/api/v1/seller-requests')->assertStatus(401);
        $this->postJson('/api/v1/seller-requests', [])->assertStatus(401);

        // 1. Create via API with primary + extra audio + photo
        $createRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->post('/api/v1/seller-requests', [
                'seller_name'     => 'মোস্তাফিজুর রহমান',
                'whatsapp_number' => '01911223344',
                'property_type'   => 'land',
                'text_note'       => 'পূর্বাচল সেক্টর ৪ এ ৫ কাঠা প্লট।',
                'secs'            => 45,
                'notify_telegram' => false,
                'audio'           => UploadedFile::fake()->create('part1.webm', 200, 'audio/webm'),
                'extra_audios'    => [UploadedFile::fake()->create('part2.webm', 150, 'audio/webm')],
                'media'           => [UploadedFile::fake()->image('plot.jpg', 800, 600)],
            ]);

        $createRes->assertStatus(201);
        $createRes->assertJson([
            'success' => true,
            'data'    => [
                'seller_name'       => 'মোস্তাফিজুর রহমান',
                'whatsapp_number'   => '+8801911223344',
                'is_processed'      => false,
                'processing_state'  => 'unprocessed',
                'total_voice_clips' => 2,
            ],
        ]);

        $id = $createRes->json('data.id');
        $ref = $createRes->json('data.reference_code');

        // Create a second processed request to test processed/unprocessed filters
        $processedSub = SellerVoiceSubmission::create([
            'reference_code'  => 'PK-V-90002',
            'upload_token'    => 'tok_90002',
            'property_type'   => 'commercial',
            'seller_name'     => 'নাজমুল হাসান',
            'whatsapp_number' => '+8801711009988',
            'status'          => 'converted',
            'finalized_at'    => now(),
        ]);

        // 2. Fetch unprocessed only
        $unprocRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->getJson('/api/v1/seller-requests?processed=unprocessed');
        $unprocRes->assertStatus(200);
        $unprocRes->assertJsonPath('total', 1);
        $unprocRes->assertJsonPath('data.0.reference_code', $ref);
        $unprocRes->assertJsonPath('counts.unprocessed', 1);
        $unprocRes->assertJsonPath('counts.processed', 1);

        // 3. Fetch processed only
        $procRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->getJson('/api/v1/seller-requests?processed=processed');
        $procRes->assertStatus(200);
        $procRes->assertJsonPath('total', 1);
        $procRes->assertJsonPath('data.0.reference_code', 'PK-V-90002');

        // 4. Bulk fetch via POST
        $bulkFetchRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->postJson('/api/v1/seller-requests/bulk-fetch', [
                'codes' => [$ref, 'PK-V-90002'],
            ]);
        $bulkFetchRes->assertStatus(200);
        $bulkFetchRes->assertJsonPath('count', 2);

        // 5. Read single by reference code
        $showRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->getJson("/api/v1/seller-requests/{$ref}");
        $showRes->assertStatus(200);
        $showRes->assertJsonPath('data.id', $id);
        $this->assertCount(2, $showRes->json('data.voice_clips'));
        $this->assertCount(1, $showRes->json('data.attachments'));

        // 6. Stream primary audio file via API
        $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->get("/api/v1/seller-requests/{$ref}/files/audio/primary")
            ->assertStatus(200);

        // 7. Update single request (AI summary, extracted data & status)
        $updateRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->patchJson("/api/v1/seller-requests/{$ref}", [
                'status'            => 'reviewing',
                'ai_summary'        => 'পূর্বাচল সেক্টর ৪, ৫ কাঠা দক্ষিণমুখী প্লট।',
                'ai_extracted_data' => ['area' => 'Purbachal', 'size' => 5],
                'admin_notes'       => 'প্রথম ভয়েস যাচাই সম্পন্ন।',
            ]);
        $updateRes->assertStatus(200);
        $updateRes->assertJsonPath('data.status', 'reviewing');
        $updateRes->assertJsonPath('data.ai_extracted_data.area', 'Purbachal');

        // 8. Bulk status update
        $bulkStatusRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->postJson('/api/v1/seller-requests/bulk-status', [
                'codes'  => [$ref],
                'status' => 'archived',
            ]);
        $bulkStatusRes->assertStatus(200);
        $bulkStatusRes->assertJsonPath('updated_count', 1);
        $this->assertDatabaseHas('seller_voice_submissions', ['id' => $id, 'status' => 'archived']);

        // 9. Delete request & verify storage cleanup
        $delRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->deleteJson("/api/v1/seller-requests/{$ref}");
        $delRes->assertStatus(200);
        $this->assertDatabaseMissing('seller_voice_submissions', ['id' => $id]);
        Storage::disk('local')->assertMissing("voice-submissions/{$ref}/voice_{$ref}.webm");
    }

    public function test_publishing_property_from_seller_request_links_submission_and_notifies_telegram(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        Setting::set('adm_telegram_bot_token', 'fake-bot-token');
        Setting::set('adm_telegram_admin_chat_id', '6891457989');
        Setting::set('adm_auto_approve_properties', 'yes');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 202]], 200),
            '*'                  => Http::response('', 200),
        ]);

        $photoPath = Storage::disk('local')->putFileAs(
            'voice-submissions/PK-V-55555',
            UploadedFile::fake()->image('land.jpg', 800, 600),
            'photo_1.jpg'
        );

        $sub = SellerVoiceSubmission::create([
            'reference_code'  => 'PK-V-55555',
            'upload_token'    => 'tok_55555',
            'property_type'   => 'land',
            'seller_name'     => 'জাকির হোসেন',
            'whatsapp_number' => '+8801711334455',
            'media_files'     => [
                ['path' => $photoPath, 'kind' => 'photo', 'name' => 'photo_1.jpg', 'size' => 1024],
            ],
            'status'          => 'new',
            'finalized_at'    => now(),
        ]);

        $pubRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->postJson('/api/v1/properties', [
                'seller_request_id' => $sub->id,
                'property_type'     => 'land',
                'area'              => 'Aftabnagar',
                'block'             => 'E',
                'road_number'       => '5',
                'road_width_ft'     => 25,
                'size'              => 3,
                'asking_price'      => '4.5cr',
                'facing'            => 'South',
                'status'            => 'live',
                'ai_summary'        => 'আফতাবনগর ই ব্লকে ৩ কাঠা দক্ষিণমুখী রেডি প্লট।',
            ]);

        $pubRes->assertStatus(201);
        $propId = $pubRes->json('data.id');
        $propCode = $pubRes->json('data.property_code');

        $sub->refresh();
        $this->assertEquals('converted', $sub->status);
        $this->assertEquals($propId, $sub->converted_property_id);
        $this->assertEquals('আফতাবনগর ই ব্লকে ৩ কাঠা দক্ষিণমুখী রেডি প্লট।', $sub->ai_summary);

        $property = Property::findOrFail($propId);
        $this->assertEquals('live', $property->status);
        $this->assertGreaterThan(0, $property->media()->where('media_type', 'photo')->count());

        Http::assertSent(function ($request) use ($propCode) {
            if (!str_contains($request->url(), 'api.telegram.org/botfake-bot-token/sendMessage')) {
                return false;
            }
            $text = (string) ($request['text'] ?? '');
            return str_contains($text, 'নতুন প্রপার্টি পাবলিশ হয়েছে (LIVE)')
                && str_contains($text, $propCode)
                && str_contains($text, 'PK-V-55555');
        });
    }

    public function test_property_submission_stays_pending_and_notifies_telegram_when_auto_approve_is_off(): void
    {
        Setting::set('adm_telegram_bot_token', 'fake-bot-token');
        Setting::set('adm_telegram_admin_chat_id', '6891457989');
        Setting::set('adm_auto_approve_properties', 'no');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 303]], 200),
            '*'                  => Http::response('', 200),
        ]);

        // 1. API submission attempting status=live is held as pending_verification
        $apiRes = $this->withHeaders(['X-API-KEY' => $this->apiKey])
            ->postJson('/api/v1/properties', [
                'property_type' => 'land',
                'area'          => 'Aftabnagar',
                'block'         => 'B',
                'size'          => 4,
                'asking_price'  => '5cr',
                'status'        => 'live',
            ]);

        $apiRes->assertStatus(201);
        $apiRes->assertJsonPath('data.status', 'pending_verification');
        $apiCode = $apiRes->json('data.property_code');

        Http::assertSent(function ($request) use ($apiCode) {
            if (!str_contains($request->url(), 'api.telegram.org/botfake-bot-token/sendMessage')) {
                return false;
            }
            $text = (string) ($request['text'] ?? '');
            return str_contains($text, 'নতুন প্রপার্টি অ্যাপ্রুভাল পেন্ডিং')
                && str_contains($text, $apiCode);
        });

        // 2. Web form submission (/sell-property) is also held as pending_verification
        $admin = User::factory()->create(['role' => 'admin']);
        $webRes = $this->actingAs($admin)->postJson(route('property.store'), [
            'property_type' => 'land',
            'title'         => 'আফতাবনগর এ ব্লকে ৩ কাঠা প্লট',
            'area'          => 'Aftabnagar',
            'block'         => 'A',
            'size'          => 3,
            'asking_price'  => 35000000,
            'owner_name'    => 'মালিক সাহেব',
            'owner_phone'   => '01711889900',
        ]);

        $webRes->assertStatus(200);
        $webRes->assertJsonPath('status', 'pending_verification');
        $this->assertDatabaseHas('properties', [
            'title'  => 'আফতাবনগর এ ব্লকে ৩ কাঠা প্লট',
            'status' => 'pending_verification',
        ]);
    }
}

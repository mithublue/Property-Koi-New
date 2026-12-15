<?php

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterContact;
use App\Models\NewsletterContactList;
use App\Models\NewsletterForm;
use App\Models\NewsletterGuideDispatch;
use App\Models\NewsletterList;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use App\Models\Setting;
use App\Models\User;
use App\Services\Newsletter\CampaignService;
use App\Services\Newsletter\ContactImportService;
use App\Services\Newsletter\EmailValidationService;
use App\Services\Newsletter\GuideNewsletterService;
use App\Services\Newsletter\NewsletterSettings;
use App\View\Components\NewsletterForm as NewsletterFormComponent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterSystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_bulk_import_preserves_phone_leading_zero_bengali_names_and_respects_suppressions(): void
    {
        $list = NewsletterList::create(['name' => 'Main List']);
        NewsletterSuppression::create(['email' => 'unsub@example.com', 'reason' => 'unsubscribed']);

        $importer = app(ContactImportService::class);
        $report = $importer->importBatch($list, [
            ['email' => 'karim@example.com', 'name' => 'করিম আহমেদ', 'phone' => '01711000001'],
            ['email' => 'UNSUB@example.com', 'name' => 'Blocked User', 'phone' => '01711000002'],
            ['email' => 'bad-email', 'name' => 'Bad'],
        ], true);

        $this->assertSame(1, $report['created']);
        $this->assertSame(1, $report['suppressed']);
        $this->assertCount(1, $report['errors']);

        $karim = NewsletterContact::where('email', 'karim@example.com')->first();
        $this->assertNotNull($karim);
        $this->assertSame('করিম আহমেদ', $karim->name);
        $this->assertSame('01711000001', $karim->phone);
        $this->assertSame(1, $list->activeAudienceCount());
    }

    public function test_email_validation_marks_invalid_and_unknown_and_only_removes_invalid(): void
    {
        $list = NewsletterList::create(['name' => 'Val List']);
        $c1 = NewsletterContact::create(['email' => 'good@example.com']);
        $c2 = NewsletterContact::create(['email' => 'fake@mailinator.com']);
        $c3 = NewsletterContact::create(['email' => 'timeout@unknown.test']);
        $list->contacts()->attach([$c1->id, $c2->id, $c3->id], ['status' => 'active']);

        $svc = app(EmailValidationService::class);
        $res = $svc->validateBatch($list, 100, 0, function (string $domain): ?bool {
            return match ($domain) {
                'example.com' => true,
                'unknown.test' => null,
                default => false,
            };
        });

        $this->assertTrue($res['done']);
        $this->assertSame('valid', $c1->fresh()->email_check);
        $this->assertSame('invalid', $c2->fresh()->email_check);
        $this->assertSame('unknown', $c3->fresh()->email_check);

        $removed = $svc->removeInvalidFromList($list);
        $this->assertSame(1, $removed);
        $this->assertSame(2, $list->contacts()->count());
    }

    public function test_form_opt_in_unsubscribe_scanner_protection_and_resubscribe_flow(): void
    {
        $list = NewsletterList::create(['name' => 'Blog Subscribers']);
        $form = NewsletterForm::create([
            'name' => 'Sidebar Form',
            'status' => 'published',
            'list_id' => $list->id,
            'double_opt_in' => false,
            'fields' => [
                ['key' => 'email', 'label' => 'Email', 'required' => true],
                ['key' => 'name', 'label' => 'Name', 'required' => false],
            ],
        ]);

        // Pre-existing contact with filled name
        $existing = NewsletterContact::create(['email' => 'user@example.com', 'name' => 'Original Name']);

        $this->postJson('/api/newsletter/forms/'.$form->public_key.'/submit', [
            'email' => 'user@example.com',
            'name' => 'Attacker Overwrite',
        ])->assertOk()->assertJson(['status' => 'active']);

        // Existing filled field must NOT be overwritten
        $this->assertSame('Original Name', $existing->fresh()->name);

        // GET unsubscribe page must NOT suppress (email scanner protection)
        $this->get('/newsletter/unsubscribe/'.$existing->unsubscribe_token)->assertOk();
        $this->assertFalse(NewsletterSuppression::where('email', 'user@example.com')->exists());

        // POST unsubscribe suppresses
        $this->post('/newsletter/unsubscribe/'.$existing->unsubscribe_token)->assertOk();
        $this->assertTrue(NewsletterSuppression::where('email', 'user@example.com')->exists());

        // Delete contact & re-import -> still suppressed!
        $existing->delete();
        $importReport = app(ContactImportService::class)->importBatch($list, [
            ['email' => 'user@example.com', 'name' => 'Reimported'],
        ], true);
        $this->assertSame(1, $importReport['suppressed']);

        // Returning via form ALWAYS requires double opt-in verification even if form double_opt_in=false
        $res = $this->postJson('/api/newsletter/forms/'.$form->public_key.'/submit', [
            'email' => 'user@example.com',
            'name' => 'Returning User',
        ])->assertOk()->assertJson(['status' => 'pending']);

        $pivot = NewsletterContactList::where('list_id', $list->id)->first();
        $this->assertNotNull($pivot->confirm_token);

        // Confirming lifts suppression
        $this->get('/newsletter/confirm/'.$pivot->confirm_token)->assertOk();
        $this->assertFalse(NewsletterSuppression::where('email', 'user@example.com')->exists());
    }

    public function test_shortcode_renders_and_strips_cleanly(): void
    {
        $list = NewsletterList::create(['name' => 'Shortcode List']);
        $form = NewsletterForm::create([
            'name' => 'Inline Guide Form',
            'public_key' => 'guide123',
            'status' => 'published',
            'list_id' => $list->id,
            'fields' => [['key' => 'email', 'label' => 'Email', 'required' => true]],
        ]);

        $html = '<p>Intro</p>[newsletter_form key="guide123"]<p>Outro</p>';
        $rendered = NewsletterFormComponent::renderShortcodes($html);
        $this->assertStringContainsString('/api/newsletter/forms/guide123/submit', $rendered);

        $stripped = NewsletterFormComponent::stripShortcodes($html);
        $this->assertSame('<p>Intro</p><p>Outro</p>', $stripped);
    }

    public function test_campaign_sanitization_xss_escaping_dispatch_open_pixel_and_cron(): void
    {
        $list = NewsletterList::create(['name' => 'Campaign List']);
        $contact = NewsletterContact::create([
            'email' => 'reader@example.com',
            'name' => '<script>alert(1)</script>',
        ]);
        $list->contacts()->attach($contact->id, ['status' => 'active']);

        $campaignService = app(CampaignService::class);
        $sanitized = $campaignService->sanitizeBodyHtml('<p>Hello %name%</p><script>bad()</script>');
        $this->assertStringNotContainsString('<script>', $sanitized);

        $campaign = NewsletterCampaign::create([
            'type' => 'manual',
            'title' => 'Test Campaign',
            'subject' => 'Test Subject',
            'body_html' => $sanitized,
            'from_email' => 'newsletter@propertykoi.com',
            'from_name' => 'PropertyKoi',
            'reply_to' => 'support@propertykoi.com',
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinute(),
        ]);
        $campaign->lists()->sync([$list->id]);

        // Verify XSS escaping in personalization
        $personalized = $campaignService->renderPersonalized($sanitized, $contact, $contact->email, $contact->name, 'https://propertykoi.com/unsub');
        $this->assertStringNotContainsString('<script>', $personalized);
        $this->assertStringContainsString('&lt;script&gt;', $personalized);

        // Cron endpoint rejects wrong key and accepts adm_cron_secret_key
        Setting::set('adm_cron_secret_key', 'secret-cron-123');
        $this->getJson('/api/cron/newsletter-tick?key=wrong')->assertStatus(403);
        $this->getJson('/api/cron/newsletter-tick?key=secret-cron-123')
            ->assertOk()
            ->assertJson(['success' => true]);

        $recipient = NewsletterRecipient::where('campaign_id', $campaign->id)->first();
        $this->assertNotNull($recipient);
        $this->assertSame('sent', $recipient->status);
        $this->assertSame('completed', $campaign->fresh()->status);

        // Open pixel increments open_count
        $this->get('/api/newsletter/open/'.$recipient->track_token.'.gif')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/gif');

        $this->assertSame(1, $recipient->fresh()->open_count);

        // Dashboard renders
        $this->actingAs($this->admin)->get(route('admin.newsletter.dashboard'))
            ->assertOk()
            ->assertSee('Test Campaign');
    }

    public function test_blog_auto_newsletter_sweep_and_rate_limit_hold(): void
    {
        $list = NewsletterList::create(['name' => 'Auto Blog List']);
        $contact = NewsletterContact::create(['email' => 'blogfan@example.com', 'name' => 'Fan']);
        $list->contacts()->attach($contact->id, ['status' => 'active']);

        // Pre-existing published guide before enabling auto-blog
        $oldGuide = Guide::create([
            'title' => 'Old Guide',
            'slug' => 'old-guide',
            'category' => 'legal_docs',
            'content' => '<p>Old</p>',
            'is_published' => true,
        ]);

        // Turn blog_enabled ON (instant mode) -> old guide must be marked skipped
        app(NewsletterSettings::class)->save([
            'smtp_mode' => 'inherit',
            'from_email' => 'newsletter@propertykoi.com',
            'from_name' => 'PropertyKoi',
            'reply_to' => 'support@propertykoi.com',
            'blog_enabled' => '1',
            'blog_send_mode' => 'instant',
            'blog_lists' => [$list->id],
            'blog_content' => 'excerpt',
        ]);

        $this->assertSame(
            'skipped',
            NewsletterGuideDispatch::where('guide_id', $oldGuide->id)->value('result')
        );

        // Publish 4 new guides within 1 hour -> first 3 sent, 4th held as draft
        for ($i = 1; $i <= 4; $i++) {
            Guide::create([
                'title' => "New Guide {$i}",
                'slug' => "new-guide-{$i}",
                'category' => 'legal_docs',
                'content' => "<p>Content {$i}</p>",
                'is_published' => true,
            ]);
        }

        app(GuideNewsletterService::class)->sweep();

        $this->assertSame(3, NewsletterGuideDispatch::where('result', 'sent')->count());
        $this->assertSame(1, NewsletterGuideDispatch::where('result', 'held')->count());

        $heldCampaign = NewsletterCampaign::where('title', 'New Guide 4')->first();
        $this->assertNotNull($heldCampaign);
        $this->assertSame('draft', $heldCampaign->status);
    }

    public function test_daily_guide_automation_sends_full_html_as_individual_emails_to_contact_list(): void
    {
        $list = NewsletterList::create(['name' => 'Daily Guide Subscribers']);
        $c1 = NewsletterContact::create(['email' => 'sub1@example.com', 'name' => 'রহিম']);
        $c2 = NewsletterContact::create(['email' => 'sub2@example.com', 'name' => 'করিম']);
        $list->contacts()->attach([$c1->id, $c2->id], ['status' => 'active']);

        // Configure Daily Guide Automation via AutomationController
        $this->actingAs($this->admin)->post(route('admin.newsletter.automation.update'), [
            'blog_enabled' => '1',
            'blog_send_mode' => 'daily_once',
            'blog_daily_time' => '00:01',
            'blog_content' => 'full',
            'blog_subject_prefix' => '[দৈনিক গাইড]',
            'blog_lists' => [$list->id],
        ])->assertRedirect(route('admin.newsletter.automation.index'));

        // Publish today's guide with full HTML content & FAQ
        $guide = Guide::create([
            'title' => 'আফতাবনগরে ফ্ল্যাট কেনার সম্পূর্ণ গাইড ২০২৬',
            'slug' => 'aftabnagar-flat-buying-full-guide-2026',
            'category' => 'buying_guides',
            'excerpt' => 'সংক্ষিপ্ত বিবরণ',
            'content' => '<h2>মূল ধাপসমূহ</h2><p>সম্পূর্ণ বিস্তারিত গাইড কন্টেন্ট এখানে আছে।</p>',
            'faqs' => [['question' => 'রাজউক অনুমোদন কীভাবে যাচাই করব?', 'answer' => 'রাজউক পোর্টালে চেক করুন।']],
            'is_published' => true,
        ]);

        // Trigger daily automation via run-now
        $this->actingAs($this->admin)->post(route('admin.newsletter.automation.run-now'))
            ->assertRedirect(route('admin.newsletter.automation.index'));

        // Dispatch individual emails via tick
        app(\App\Services\Newsletter\NewsletterDispatcher::class)->tick(false);

        $campaign = NewsletterCampaign::where('type', 'blog')->where('title', $guide->title)->first();
        $this->assertNotNull($campaign);
        $this->assertSame('[দৈনিক গাইড] ' . $guide->title, $campaign->subject);
        $this->assertStringContainsString('সম্পূর্ণ বিস্তারিত গাইড কন্টেন্ট এখানে আছে।', $campaign->body_html);
        $this->assertStringContainsString('রাজউক অনুমোদন কীভাবে যাচাই করব?', $campaign->body_html);
        $this->assertSame('completed', $campaign->fresh()->status);

        // Both subscribers received individual emails
        $this->assertSame(2, NewsletterRecipient::where('campaign_id', $campaign->id)->where('status', 'sent')->count());

        // Automation page & Medium/Gutenberg Block Editor render cleanly
        $this->actingAs($this->admin)->get(route('admin.newsletter.automation.index'))
            ->assertOk()
            ->assertSee($guide->title);

        $this->actingAs($this->admin)->get(route('admin.newsletter.campaigns.create'))
            ->assertOk()
            ->assertSee('ব্লক এডিটর (Medium / Gutenberg)');
    }

    public function test_campaign_visual_open_tracking_report_and_csv_export(): void
    {
        $campaign = NewsletterCampaign::create([
            'type' => 'manual',
            'title' => 'Open Report Campaign',
            'subject' => 'Open Report Subject',
            'body_html' => '<p>Hello</p>',
            'from_email' => 'newsletter@propertykoi.com',
            'from_name' => 'PropertyKoi',
            'reply_to' => 'support@propertykoi.com',
            'status' => 'completed',
            'started_at' => now()->subHour(),
            'completed_at' => now()->subMinutes(30),
        ]);

        $r1 = NewsletterRecipient::create([
            'campaign_id' => $campaign->id,
            'email' => 'reader-open@example.com',
            'name' => 'ওপেন ইউজার',
            'status' => 'sent',
            'sent_at' => now()->subMinutes(50),
        ]);
        $r2 = NewsletterRecipient::create([
            'campaign_id' => $campaign->id,
            'email' => 'reader-closed@example.com',
            'name' => 'আনওপেন ইউজার',
            'status' => 'sent',
            'sent_at' => now()->subMinutes(50),
        ]);

        // Simulate 2 opens by r1 via open pixel
        $this->get('/api/newsletter/open/' . $r1->track_token . '.gif')->assertOk();
        $this->get('/api/newsletter/open/' . $r1->track_token . '.gif')->assertOk();

        // Main report page shows 50.00% open rate, 1 opened, 1 unopened, 2 total opens
        $this->actingAs($this->admin)->get(route('admin.newsletter.campaigns.report', $campaign))
            ->assertOk()
            ->assertSee('50.00%')
            ->assertSee('ওপেন ইউজার')
            ->assertSee('2 বার')
            ->assertSee('আনওপেন ইউজার');

        // Unopened filter shows only unopened user
        $this->actingAs($this->admin)->get(route('admin.newsletter.campaigns.report', ['campaign' => $campaign, 'filter' => 'unopened']))
            ->assertOk()
            ->assertSee('reader-closed@example.com')
            ->assertDontSee('reader-open@example.com');

        // CSV export works
        $this->actingAs($this->admin)->get(route('admin.newsletter.campaigns.report.export', ['campaign' => $campaign, 'filter' => 'opened']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_guide_email_includes_permalink_dynamic_category_cta_and_supports_custom_ai_cta(): void
    {
        $list = NewsletterList::create(['name' => 'CTA Test List']);
        $contact = NewsletterContact::create(['email' => 'cta-reader@example.com', 'name' => 'পাঠক']);
        $list->contacts()->attach($contact->id, ['status' => 'active']);

        Setting::set('adm_newsletter_blog_lists', json_encode([$list->id]));
        Setting::set('adm_newsletter_blog_content', 'full');

        $guide = Guide::create([
            'title' => 'রাজউক বিল্ডিং প্ল্যান এপ্রুভাল গাইড ২০২৬',
            'slug' => 'rajuk-plan-approval-guide-2026',
            'category' => 'rajuk_dap',
            'content' => '<p>রাজউক প্ল্যান পাসের নিয়মাবলী।</p>',
            'is_published' => true,
        ]);

        $svc = app(GuideNewsletterService::class);

        // 1. Default dynamic category CTA includes Quick Summary box + permalink + Development & RAJUK Approval services
        $defaultHtml = $svc->buildGuideEmailHtml($guide, 'full');
        $this->assertStringContainsString('এক নজরে সারসংক্ষেপ (Quick Summary)', $defaultHtml);
        $this->assertStringContainsString('/guides/rajuk-plan-approval-guide-2026', $defaultHtml);
        $this->assertStringContainsString('রাজউক এপ্রুভাল', $defaultHtml);
        $this->assertStringContainsString('প্রপার্টি ডেভেলপমেন্ট', $defaultHtml);

        // 2. Custom AI Summary + Custom AI CTA override defaults & sanitize scripts
        $customSummary = '<ul><li>মূল পয়েন্ট ১</li><li>মূল পয়েন্ট ২</li></ul>';
        $customCta = '<div style="padding:16px;"><h3>আপনার প্লটের রাজউক প্ল্যান পাস করাতে চান?</h3><script>evil()</script></div>';
        $res = $svc->dispatchGuideWithCustomCta($guide, $customCta, 'কাস্টম সাবজেক্ট', true, $customSummary);
        $this->assertTrue($res['dispatched']);

        $campaign = NewsletterCampaign::find($res['campaign_id']);
        $this->assertSame('কাস্টম সাবজেক্ট', $campaign->subject);
        $this->assertStringContainsString('মূল পয়েন্ট ১', $campaign->body_html);
        $this->assertStringContainsString('আপনার প্লটের রাজউক প্ল্যান পাস করাতে চান?', $campaign->body_html);
        $this->assertStringNotContainsString('<script>', $campaign->body_html);
        $this->assertStringContainsString('/guides/rajuk-plan-approval-guide-2026', $campaign->body_html);
    }

    public function test_public_newsletter_subscribe_page_renders_active_form(): void
    {
        // Without a published form yet -> renders cleanly
        $this->get(route('newsletter.subscribe'))
            ->assertOk()
            ->assertSee('নিউজলেটার');

        $list = NewsletterList::create(['name' => 'Public Subscribers']);
        $form = NewsletterForm::create([
            'name' => 'Main Subscribe Form',
            'public_key' => 'publicmain1',
            'status' => 'published',
            'list_id' => $list->id,
            'fields' => [
                ['key' => 'email', 'label' => 'আপনার ইমেইল', 'required' => true],
                ['key' => 'name', 'label' => 'আপনার নাম', 'required' => false],
            ],
        ]);

        $this->get(route('newsletter.subscribe'))
            ->assertOk()
            ->assertSee('/api/newsletter/forms/publicmain1/submit')
            ->assertSee('আপনার ইমেইল');
    }
}

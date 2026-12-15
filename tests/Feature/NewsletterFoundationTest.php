<?php

namespace Tests\Feature;

use App\Models\Guide;
use App\Models\NewsletterGuideDispatch;
use App\Models\Setting;
use App\Models\User;
use App\Services\Newsletter\NewsletterMailer;
use App\Services\Newsletter\NewsletterSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class NewsletterFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_admin_settings_page_renders_newsletter_tab_without_plaintext_password(): void
    {
        Setting::set('adm_newsletter_smtp_mode', 'custom');
        Setting::set('adm_newsletter_smtp_host', 'smtp.custom-nl.test');
        Setting::set('adm_newsletter_smtp_password', Crypt::encryptString('super-secret-nl-pass'));

        $response = $this->actingAs($this->admin)->get(route('admin.settings.index'));

        $response->assertOk();
        $response->assertSee('নিউজলেটার');
        $response->assertSee('smtp.custom-nl.test');
        $response->assertDontSee('super-secret-nl-pass');
    }

    public function test_saving_general_tab_does_not_overwrite_newsletter_settings(): void
    {
        $this->actingAs($this->admin)->post(route('admin.newsletter.settings.update'), [
            'smtp_mode' => 'custom',
            'smtp_host' => 'smtp.newsletter.example',
            'smtp_port' => 465,
            'smtp_encryption' => 'ssl',
            'smtp_username' => 'nl@propertykoi.com',
            'smtp_password' => 'nl-pass-123',
            'from_email' => 'newsletter@propertykoi.com',
            'from_name' => 'PropertyKoi Newsletter',
            'reply_to' => 'reply@propertykoi.com',
            'per_minute' => 15,
            'per_day' => 300,
        ])->assertRedirect();

        // Save General tab via the main settings form
        $this->actingAs($this->admin)->post(route('admin.settings.update'), [
            'tab' => 'general',
            'adm_site_name' => 'PropertyKoi Updated',
        ])->assertRedirect();

        $nl = app(NewsletterSettings::class);
        $this->assertSame('custom', $nl->smtpMode());
        $smtp = $nl->smtpConfig();
        $this->assertSame('smtp.newsletter.example', $smtp['host']);
        $this->assertSame('nl-pass-123', $smtp['password']);
        $this->assertSame('newsletter@propertykoi.com', $nl->senderConfig()['from_email']);
    }

    public function test_newsletter_mailer_maps_encryption_to_laravel_13_scheme_without_mutating_global_config(): void
    {
        config(['mail.mailers.smtp.host' => 'global.smtp.test']);
        $mailer = app(NewsletterMailer::class);

        $ssl = $mailer->buildMailerConfig(['host' => 'nl.test', 'port' => 465, 'encryption' => 'ssl', 'username' => 'u', 'password' => 'p']);
        $this->assertSame('smtps', $ssl['scheme']);
        $this->assertArrayNotHasKey('encryption', $ssl);

        $tls = $mailer->buildMailerConfig(['host' => 'nl.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'u', 'password' => 'p']);
        $this->assertSame('smtp', $tls['scheme']);
        $this->assertTrue($tls['require_tls']);

        $none = $mailer->buildMailerConfig(['host' => 'nl.test', 'port' => 25, 'encryption' => 'none', 'username' => 'u', 'password' => 'p']);
        $this->assertSame('smtp', $none['scheme']);
        $this->assertFalse($none['auto_tls']);

        // Global config remains untouched
        $this->assertSame('global.smtp.test', config('mail.mailers.smtp.host'));
    }

    public function test_slack_webhook_rejects_non_slack_urls(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.newsletter.settings.update'), [
            'smtp_mode' => 'inherit',
            'from_email' => 'newsletter@propertykoi.com',
            'from_name' => 'PropertyKoi',
            'reply_to' => 'support@propertykoi.com',
            'slack_enabled' => '1',
            'slack_webhook_url' => 'https://evil.example.com/hook',
        ]);

        $response->assertSessionHasErrors('slack_webhook_url');
    }

    public function test_newsletter_test_email_endpoint_succeeds_with_array_mailer(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.newsletter.settings.test-email'), [
            'test_email' => 'tester@propertykoi.com',
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_seed_migration_marks_existing_published_guides_as_skipped(): void
    {
        $guide = Guide::create([
            'title' => 'Existing Guide',
            'slug' => 'existing-guide-before-nl',
            'category' => 'legal_docs',
            'content' => '<p>Body</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $migration = require database_path('migrations/2026_12_06_000002_seed_existing_published_guides_into_newsletter_dispatches.php');
        $migration->up();

        $dispatch = NewsletterGuideDispatch::where('guide_id', $guide->id)->first();
        $this->assertNotNull($dispatch);
        $this->assertSame('skipped', $dispatch->result);
        $this->assertSame('pre_existing_before_newsletter', $dispatch->reason);
    }
}

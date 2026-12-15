<?php

namespace App\Services\Newsletter;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

class NewsletterSettings
{
    public const DEFAULTS = [
        'adm_newsletter_smtp_mode' => 'inherit',
        'adm_newsletter_smtp_host' => '',
        'adm_newsletter_smtp_port' => 587,
        'adm_newsletter_smtp_encryption' => 'tls',
        'adm_newsletter_smtp_username' => '',
        'adm_newsletter_smtp_password' => '',
        'adm_newsletter_from_email' => '',
        'adm_newsletter_from_name' => '',
        'adm_newsletter_reply_to' => '',
        'adm_newsletter_confirmation_page' => '',
        'adm_newsletter_msg_subscribed' => 'ধন্যবাদ! আপনি সফলভাবে আমাদের নিউজলেটারে যুক্ত হয়েছেন।',
        'adm_newsletter_msg_check_email' => 'আপনার ইমেইলে একটি ভেরিফিকেশন লিঙ্ক পাঠানো হয়েছে। অনুগ্রহ করে ইনবক্স চেক করে কনফার্ম করুন।',
        'adm_newsletter_msg_already_subscribed' => 'এই ইমেইলটি ইতিমধ্যেই আমাদের নিউজলেটার লিস্টে যুক্ত আছে।',
        'adm_newsletter_msg_confirmed' => 'দারুণ! আপনার ইমেইল ভেরিফিকেশন সম্পন্ন হয়েছে। এখন থেকে নিয়মিত আপডেট পাবেন।',
        'adm_newsletter_msg_invalid' => 'দুঃখিত, লিঙ্কটি সঠিক নয় অথবা মেয়াদ শেষ হয়ে গেছে।',
        'adm_newsletter_verification_subject' => 'নিউজলেটার সাবস্ক্রিপশন কনফার্ম করুন — PropertyKoi',
        'adm_newsletter_verification_body' => '<p>হ্যালো %name|বন্ধু%,</p><p>PropertyKoi নিউজলেটারে সাবস্ক্রাইব করার জন্য ধন্যবাদ। নিচের বাটনে ক্লিক করে আপনার ইমেইলটি কনফার্ম করুন:</p><p><a href="%confirm_url%">ইমেইল কনফার্ম করুন</a></p>',
        'adm_newsletter_recaptcha_enabled' => 'no',
        'adm_newsletter_recaptcha_site_key' => '',
        'adm_newsletter_recaptcha_secret' => '',
        'adm_newsletter_recaptcha_min_score' => '0.5',
        'adm_newsletter_slack_enabled' => 'no',
        'adm_newsletter_slack_webhook_url' => '',
        'adm_newsletter_slack_notify_subscribe' => 'yes',
        'adm_newsletter_slack_notify_campaign' => 'yes',
        'adm_newsletter_blog_enabled' => 'no',
        'adm_newsletter_blog_lists' => '[]',
        'adm_newsletter_blog_content' => 'full',
        'adm_newsletter_blog_send_mode' => 'daily_once',
        'adm_newsletter_blog_daily_time' => '10:00',
        'adm_newsletter_blog_subject_prefix' => '',
        'adm_newsletter_per_minute' => 20,
        'adm_newsletter_per_day' => 400,
    ];

    public function get(string $key, mixed $fallback = null): mixed
    {
        $val = Setting::get($key, null);
        if ($val !== null && $val !== '') {
            return $val;
        }

        if ($fallback !== null) {
            return $fallback;
        }

        return self::DEFAULTS[$key] ?? null;
    }

    public function smtpMode(): string
    {
        $mode = (string) $this->get('adm_newsletter_smtp_mode', 'inherit');

        return in_array($mode, ['inherit', 'custom'], true) ? $mode : 'inherit';
    }

    /**
     * Inherited global SMTP values from adm_mail_* (with config fallback).
     */
    public function inheritedSmtpConfig(): array
    {
        $nonEmpty = static fn (string $key, mixed $fallback): mixed => (($v = Setting::get($key, null)) !== null && $v !== '') ? $v : $fallback;

        return [
            'host' => (string) $nonEmpty('adm_mail_host', config('mail.mailers.smtp.host', '')),
            'port' => max(1, (int) $nonEmpty('adm_mail_port', config('mail.mailers.smtp.port', 587))),
            'encryption' => (string) $nonEmpty('adm_mail_encryption', 'tls'),
            'username' => (string) $nonEmpty('adm_mail_username', config('mail.mailers.smtp.username', '')),
            'password' => (string) $nonEmpty('adm_mail_password', config('mail.mailers.smtp.password', '')),
        ];
    }

    /**
     * Effective SMTP config used by NewsletterMailer.
     */
    public function smtpConfig(): array
    {
        if ($this->smtpMode() === 'inherit') {
            return $this->inheritedSmtpConfig();
        }

        $encrypted = (string) Setting::get('adm_newsletter_smtp_password', '');
        $password = '';
        if ($encrypted !== '') {
            try {
                $password = Crypt::decryptString($encrypted);
            } catch (\Throwable $e) {
                $password = '';
            }
        }

        return [
            'host' => (string) $this->get('adm_newsletter_smtp_host', ''),
            'port' => (int) $this->get('adm_newsletter_smtp_port', 587),
            'encryption' => (string) $this->get('adm_newsletter_smtp_encryption', 'tls'),
            'username' => (string) $this->get('adm_newsletter_smtp_username', ''),
            'password' => $password,
        ];
    }

    public function senderConfig(): array
    {
        $nonEmpty = static fn (string $key, mixed $fallback): string => (($v = Setting::get($key, null)) !== null && trim((string) $v) !== '') ? trim((string) $v) : (string) $fallback;

        $defaultFromEmail = $nonEmpty('adm_mail_from_address', config('mail.from.address') ?: 'support@propertykoi.com');
        $defaultFromName = $nonEmpty('adm_mail_from_name', config('mail.from.name') ?: 'PropertyKoi');
        $defaultReplyTo = $nonEmpty('adm_site_email', $defaultFromEmail ?: 'support@propertykoi.com');

        return [
            'from_email' => (string) $this->get('adm_newsletter_from_email', $defaultFromEmail),
            'from_name' => (string) $this->get('adm_newsletter_from_name', $defaultFromName),
            'reply_to' => (string) $this->get('adm_newsletter_reply_to', $defaultReplyTo),
        ];
    }

    /**
     * Safe array for rendering the admin settings view (never includes plaintext password).
     */
    public function forView(): array
    {
        $inherited = $this->inheritedSmtpConfig();
        $sender = $this->senderConfig();
        $mode = $this->smtpMode();

        $customHost = (string) Setting::get('adm_newsletter_smtp_host', '');
        $customPort = (int) Setting::get('adm_newsletter_smtp_port', 0);
        $customEnc = (string) Setting::get('adm_newsletter_smtp_encryption', '');
        $customUser = (string) Setting::get('adm_newsletter_smtp_username', '');
        $hasCustomPass = ((string) Setting::get('adm_newsletter_smtp_password', '')) !== '';
        $hasInheritedPass = $inherited['password'] !== '';

        $blogListsRaw = (string) $this->get('adm_newsletter_blog_lists', '[]');
        $blogLists = json_decode($blogListsRaw, true);
        if (! is_array($blogLists)) {
            $blogLists = [];
        }

        return [
            'smtp_mode' => $mode,
            'smtp_host' => $mode === 'custom' && $customHost !== '' ? $customHost : $inherited['host'],
            'smtp_port' => $mode === 'custom' && $customPort > 0 ? $customPort : $inherited['port'],
            'smtp_encryption' => $mode === 'custom' && $customEnc !== '' ? $customEnc : $inherited['encryption'],
            'smtp_username' => $mode === 'custom' && $customUser !== '' ? $customUser : $inherited['username'],
            'has_custom_password' => $hasCustomPass,
            'has_inherited_password' => $hasInheritedPass,
            'inherited_smtp' => [
                'host' => $inherited['host'],
                'port' => $inherited['port'],
                'encryption' => $inherited['encryption'],
                'username' => $inherited['username'],
                'has_password' => $hasInheritedPass,
            ],
            'from_email' => $sender['from_email'],
            'from_name' => $sender['from_name'],
            'reply_to' => $sender['reply_to'],
            'confirmation_page' => (string) $this->get('adm_newsletter_confirmation_page', ''),
            'msg_subscribed' => (string) $this->get('adm_newsletter_msg_subscribed'),
            'msg_check_email' => (string) $this->get('adm_newsletter_msg_check_email'),
            'msg_already_subscribed' => (string) $this->get('adm_newsletter_msg_already_subscribed'),
            'msg_confirmed' => (string) $this->get('adm_newsletter_msg_confirmed'),
            'msg_invalid' => (string) $this->get('adm_newsletter_msg_invalid'),
            'verification_subject' => (string) $this->get('adm_newsletter_verification_subject'),
            'verification_body' => (string) $this->get('adm_newsletter_verification_body'),
            'recaptcha_enabled' => $this->get('adm_newsletter_recaptcha_enabled') === 'yes',
            'recaptcha_site_key' => (string) $this->get('adm_newsletter_recaptcha_site_key', ''),
            'has_recaptcha_secret' => ((string) Setting::get('adm_newsletter_recaptcha_secret', '')) !== '',
            'recaptcha_min_score' => (string) $this->get('adm_newsletter_recaptcha_min_score', '0.5'),
            'slack_enabled' => $this->get('adm_newsletter_slack_enabled') === 'yes',
            'slack_webhook_url' => (string) $this->get('adm_newsletter_slack_webhook_url', ''),
            'slack_notify_subscribe' => $this->get('adm_newsletter_slack_notify_subscribe') === 'yes',
            'slack_notify_campaign' => $this->get('adm_newsletter_slack_notify_campaign') === 'yes',
            'blog_enabled' => $this->get('adm_newsletter_blog_enabled') === 'yes',
            'blog_lists' => array_map('intval', $blogLists),
            'blog_content' => (string) $this->get('adm_newsletter_blog_content', 'full'),
            'blog_send_mode' => (string) $this->get('adm_newsletter_blog_send_mode', 'daily_once'),
            'blog_daily_time' => (string) $this->get('adm_newsletter_blog_daily_time', '10:00'),
            'blog_subject_prefix' => (string) $this->get('adm_newsletter_blog_subject_prefix', ''),
            'per_minute' => max(1, (int) $this->get('adm_newsletter_per_minute', 20)),
            'per_day' => max(1, (int) $this->get('adm_newsletter_per_day', 400)),
        ];
    }

    public function save(array $data): void
    {
        $previousMode = $this->smtpMode();
        $mode = ($data['smtp_mode'] ?? 'inherit') === 'custom' ? 'custom' : 'inherit';

        $slackWebhook = trim((string) ($data['slack_webhook_url'] ?? ''));
        if ($slackWebhook !== '' && ! str_starts_with($slackWebhook, 'https://hooks.slack.com/')) {
            throw new InvalidArgumentException('Slack Webhook URL অবশ্যই https://hooks.slack.com/ দিয়ে শুরু হতে হবে।');
        }

        Setting::set('adm_newsletter_smtp_mode', $mode);

        if ($mode === 'custom') {
            Setting::set('adm_newsletter_smtp_host', trim((string) ($data['smtp_host'] ?? '')));
            Setting::set('adm_newsletter_smtp_port', max(1, (int) ($data['smtp_port'] ?? 587)));
            $enc = (string) ($data['smtp_encryption'] ?? 'tls');
            Setting::set('adm_newsletter_smtp_encryption', in_array($enc, ['tls', 'ssl', 'none'], true) ? $enc : 'tls');
            Setting::set('adm_newsletter_smtp_username', trim((string) ($data['smtp_username'] ?? '')));

            $newPassword = (string) ($data['smtp_password'] ?? '');
            $existingEncrypted = (string) Setting::get('adm_newsletter_smtp_password', '');

            if ($newPassword !== '') {
                Setting::set('adm_newsletter_smtp_password', Crypt::encryptString($newPassword));
            } elseif ($previousMode === 'inherit' && $existingEncrypted === '') {
                $inheritedPass = (string) Setting::get('adm_mail_password', config('mail.mailers.smtp.password', ''));
                if ($inheritedPass !== '') {
                    Setting::set('adm_newsletter_smtp_password', Crypt::encryptString($inheritedPass));
                }
            }
        }

        Setting::set('adm_newsletter_from_email', trim((string) ($data['from_email'] ?? '')));
        Setting::set('adm_newsletter_from_name', trim((string) ($data['from_name'] ?? '')));
        Setting::set('adm_newsletter_reply_to', trim((string) ($data['reply_to'] ?? '')));

        Setting::set('adm_newsletter_confirmation_page', trim((string) ($data['confirmation_page'] ?? '')));
        Setting::set('adm_newsletter_msg_subscribed', trim((string) ($data['msg_subscribed'] ?? self::DEFAULTS['adm_newsletter_msg_subscribed'])));
        Setting::set('adm_newsletter_msg_check_email', trim((string) ($data['msg_check_email'] ?? self::DEFAULTS['adm_newsletter_msg_check_email'])));
        Setting::set('adm_newsletter_msg_already_subscribed', trim((string) ($data['msg_already_subscribed'] ?? self::DEFAULTS['adm_newsletter_msg_already_subscribed'])));
        Setting::set('adm_newsletter_msg_confirmed', trim((string) ($data['msg_confirmed'] ?? self::DEFAULTS['adm_newsletter_msg_confirmed'])));
        Setting::set('adm_newsletter_msg_invalid', trim((string) ($data['msg_invalid'] ?? self::DEFAULTS['adm_newsletter_msg_invalid'])));
        Setting::set('adm_newsletter_verification_subject', trim((string) ($data['verification_subject'] ?? self::DEFAULTS['adm_newsletter_verification_subject'])));
        Setting::set('adm_newsletter_verification_body', (string) ($data['verification_body'] ?? self::DEFAULTS['adm_newsletter_verification_body']));

        Setting::set('adm_newsletter_recaptcha_enabled', ! empty($data['recaptcha_enabled']) ? 'yes' : 'no');
        Setting::set('adm_newsletter_recaptcha_site_key', trim((string) ($data['recaptcha_site_key'] ?? '')));
        if (! empty($data['recaptcha_secret'])) {
            Setting::set('adm_newsletter_recaptcha_secret', Crypt::encryptString(trim((string) $data['recaptcha_secret'])));
        }
        $score = (float) ($data['recaptcha_min_score'] ?? 0.5);
        Setting::set('adm_newsletter_recaptcha_min_score', (string) min(1.0, max(0.0, $score)));

        Setting::set('adm_newsletter_slack_enabled', ! empty($data['slack_enabled']) ? 'yes' : 'no');
        Setting::set('adm_newsletter_slack_webhook_url', $slackWebhook);
        Setting::set('adm_newsletter_slack_notify_subscribe', ! empty($data['slack_notify_subscribe']) ? 'yes' : 'no');
        Setting::set('adm_newsletter_slack_notify_campaign', ! empty($data['slack_notify_campaign']) ? 'yes' : 'no');

        $previousBlogEnabled = $this->get('adm_newsletter_blog_enabled', 'no') === 'yes';
        $newBlogEnabled = ! empty($data['blog_enabled']);

        Setting::set('adm_newsletter_blog_enabled', $newBlogEnabled ? 'yes' : 'no');
        $blogLists = array_values(array_unique(array_map('intval', (array) ($data['blog_lists'] ?? []))));
        Setting::set('adm_newsletter_blog_lists', json_encode($blogLists));
        $blogContent = ($data['blog_content'] ?? 'full') === 'excerpt' ? 'excerpt' : 'full';
        Setting::set('adm_newsletter_blog_content', $blogContent);

        if (array_key_exists('blog_send_mode', $data)) {
            $sendMode = ($data['blog_send_mode'] ?? 'daily_once') === 'instant' ? 'instant' : 'daily_once';
            Setting::set('adm_newsletter_blog_send_mode', $sendMode);
        }
        if (array_key_exists('blog_daily_time', $data)) {
            $time = trim((string) ($data['blog_daily_time'] ?? '10:00'));
            if (preg_match('/^\d{2}:\d{2}$/', $time)) {
                Setting::set('adm_newsletter_blog_daily_time', $time);
            }
        }
        if (array_key_exists('blog_subject_prefix', $data)) {
            Setting::set('adm_newsletter_blog_subject_prefix', trim((string) ($data['blog_subject_prefix'] ?? '')));
        }

        if (! $previousBlogEnabled && $newBlogEnabled && class_exists(GuideNewsletterService::class)) {
            app(GuideNewsletterService::class)->markExistingPublishedAsSkipped();
        }

        Setting::set('adm_newsletter_per_minute', max(1, (int) ($data['per_minute'] ?? 20)));
        Setting::set('adm_newsletter_per_day', max(1, (int) ($data['per_day'] ?? 400)));
    }
}

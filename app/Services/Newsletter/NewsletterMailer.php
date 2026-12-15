<?php

namespace App\Services\Newsletter;

use Illuminate\Mail\Mailer;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class NewsletterMailer
{
    public function __construct(
        protected NewsletterSettings $settings
    ) {}

    /**
     * Build an isolated Laravel 13 SMTP mailer config without mutating global config('mail.*').
     */
    public function buildMailerConfig(?array $overrideSmtp = null): array
    {
        $smtp = $overrideSmtp ?? $this->settings->smtpConfig();
        $encryption = strtolower(trim((string) ($smtp['encryption'] ?? 'tls')));

        $config = [
            'transport' => 'smtp',
            'host' => (string) ($smtp['host'] ?? ''),
            'port' => (int) ($smtp['port'] ?? 587),
            'username' => $smtp['username'] ?? null,
            'password' => $smtp['password'] ?? null,
            'timeout' => 20,
        ];

        if ($encryption === 'ssl') {
            $config['scheme'] = 'smtps';
        } elseif ($encryption === 'tls') {
            $config['scheme'] = 'smtp';
            $config['require_tls'] = true;
        } else {
            $config['scheme'] = 'smtp';
            $config['auto_tls'] = false;
        }

        return $config;
    }

    public function mailer(?array $overrideSmtp = null): Mailer
    {
        if (app()->environment('testing') && config('mail.default') === 'array' && $overrideSmtp === null) {
            return Mail::mailer('array');
        }

        $config = $this->buildMailerConfig($overrideSmtp);

        if (empty($config['host'])) {
            return Mail::mailer();
        }

        return Mail::build($config);
    }

    /**
     * Send an email via the isolated newsletter mailer.
     */
    public function send(
        string $toEmail,
        ?string $toName,
        string $subject,
        string $htmlBody,
        ?string $textBody = null,
        ?string $fromEmail = null,
        ?string $fromName = null,
        ?string $replyTo = null,
        ?string $unsubscribeUrl = null,
        ?array $overrideSmtp = null
    ): void {
        $sender = $this->settings->senderConfig();
        $fromEmail = trim((string) ($fromEmail ?: $sender['from_email']));
        if (! filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = (string) (config('mail.from.address') ?: 'support@propertykoi.com');
        }
        $fromName = trim((string) ($fromName ?: $sender['from_name'])) ?: 'PropertyKoi';
        $replyTo = trim((string) ($replyTo ?: $sender['reply_to']));

        $plainText = $textBody ?? trim(html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlBody)), ENT_QUOTES, 'UTF-8'));

        $this->mailer($overrideSmtp)->send([], [], function (Message $message) use (
            $toEmail,
            $toName,
            $subject,
            $htmlBody,
            $plainText,
            $fromEmail,
            $fromName,
            $replyTo,
            $unsubscribeUrl
        ): void {
            $message->to($toEmail, $toName ?: null)
                ->from($fromEmail, $fromName ?: null)
                ->subject($subject)
                ->html($htmlBody)
                ->text($plainText);

            if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $message->replyTo($replyTo);
            }

            if (! empty($unsubscribeUrl)) {
                $headers = $message->getHeaders();
                $headers->addTextHeader('List-Unsubscribe', '<'.$unsubscribeUrl.'>');
                $headers->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            }
        });
    }

    /**
     * Send a test email (prepends [TEST] to subject; never counted in analytics).
     */
    public function sendTest(string $toEmail, ?string $subject = null, ?string $htmlBody = null): void
    {
        $sender = $this->settings->senderConfig();
        $mode = $this->settings->smtpMode();
        $finalSubject = '[TEST] '.($subject ?: 'PropertyKoi নিউজলেটার SMTP টেস্ট ইমেইল');
        $finalHtml = $htmlBody ?: sprintf(
            '<div style="font-family:sans-serif;padding:20px;background:#f8fafc;border-radius:12px;"><h2 style="margin:0 0 10px;color:#0f172a;">PropertyKoi নিউজলেটার টেস্ট ইমেইল</h2><p style="color:#334155;">আপনার নিউজলেটার SMTP কনফিগারেশন (<strong>%s</strong> মোড) সফলভাবে কাজ করছে।</p><p style="color:#64748b;font-size:12px;">From: %s &lt;%s&gt; | Reply-To: %s</p></div>',
            e($mode),
            e($sender['from_name']),
            e($sender['from_email']),
            e($sender['reply_to'])
        );

        $this->send($toEmail, null, $finalSubject, $finalHtml);
    }
}

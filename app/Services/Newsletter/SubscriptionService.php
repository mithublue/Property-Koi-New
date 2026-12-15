<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterContact;
use App\Models\NewsletterContactList;
use App\Models\NewsletterForm;
use App\Models\NewsletterSuppression;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public const AVAILABLE_FIELDS = [
        'email' => 'Email',
        'name' => 'Name',
        'lastname' => 'Lastname',
        'middlename' => 'Middlename',
        'phone' => 'Phone',
        'date_of_birth' => 'Date of birth',
        'company_name' => 'Company name',
        'industry' => 'Industry',
        'department' => 'Department',
        'job_title' => 'Job title',
        'state' => 'State',
        'postal_code' => 'Postal code',
        'lead_source' => 'Lead source',
        'salary' => 'Salary',
        'country' => 'Country',
        'city' => 'City',
        'tags' => 'Tags',
    ];

    public function __construct(
        protected NewsletterSettings $settings,
        protected NewsletterMailer $mailer
    ) {}

    public function subscribe(NewsletterForm $form, array $input, ?string $ip = null): array
    {
        // 1. Honeypot
        if (! empty($input['website_hp'])) {
            return [
                'status' => 'active',
                'message' => $this->resolveSuccessMessage($form),
            ];
        }

        // 2. IP Rate limit (10 submissions per 10 minutes per IP)
        if ($ip) {
            $rlKey = 'nl_sub_'.sha1($ip);
            if (RateLimiter::tooManyAttempts($rlKey, 10)) {
                throw ValidationException::withMessages([
                    'email' => 'অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।',
                ]);
            }
            RateLimiter::hit($rlKey, 600);
        }

        // 3. reCAPTCHA v3
        $this->verifyRecaptchaIfEnabled($input['g-recaptcha-response'] ?? null, $ip);

        // 4. Validate fields
        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'email' => 'সঠিক ইমেইল ঠিকানা দিন।',
            ]);
        }

        $formFields = is_array($form->fields) ? $form->fields : [];
        foreach ($formFields as $fieldCfg) {
            $key = $fieldCfg['key'] ?? '';
            $required = ! empty($fieldCfg['required']);
            if ($required && $key !== 'email' && trim((string) ($input[$key] ?? '')) === '') {
                $label = $fieldCfg['label'] ?? (self::AVAILABLE_FIELDS[$key] ?? $key);
                throw ValidationException::withMessages([
                    $key => "{$label} ফিল্ডটি আবশ্যক।",
                ]);
            }
        }

        $list = $form->list;
        if (! $list) {
            throw ValidationException::withMessages([
                'email' => 'এই ফর্মের সাথে কোনো কন্টাক্ট লিস্ট যুক্ত নেই।',
            ]);
        }

        // 5. Create or update contact (only fill empty fields on existing contact)
        $attributes = [];
        foreach (array_keys(self::AVAILABLE_FIELDS) as $fieldKey) {
            if ($fieldKey === 'email') {
                continue;
            }
            if (isset($input[$fieldKey]) && trim((string) $input[$fieldKey]) !== '') {
                $attributes[$fieldKey] = trim((string) $input[$fieldKey]);
            }
        }

        $contact = NewsletterContact::where('email', $email)->first();
        if (! $contact) {
            $contact = NewsletterContact::create(array_merge(['email' => $email], $attributes));
        } else {
            $updates = [];
            foreach ($attributes as $k => $v) {
                if (empty($contact->{$k})) {
                    $updates[$k] = $v;
                }
            }
            if (! empty($updates)) {
                $contact->update($updates);
            }
        }

        $isSuppressed = NewsletterSuppression::where('email', $email)->exists();
        $pivot = NewsletterContactList::where('contact_id', $contact->id)
            ->where('list_id', $list->id)
            ->first();

        if ($pivot && $pivot->status === 'active' && ! $isSuppressed) {
            return [
                'status' => 'already_subscribed',
                'message' => (string) $this->settings->get('adm_newsletter_msg_already_subscribed'),
            ];
        }

        $needsDoubleOptIn = $form->double_opt_in || $isSuppressed;

        if (! $needsDoubleOptIn) {
            NewsletterContactList::updateOrCreate(
                ['contact_id' => $contact->id, 'list_id' => $list->id],
                [
                    'status' => 'active',
                    'source' => 'form',
                    'form_id' => $form->id,
                    'confirmed_at' => now(),
                    'consent_ip' => $ip,
                ]
            );

            $this->notifySlack("নতুন সাবস্ক্রাইবার: {$contact->email} ({$list->name})");

            return [
                'status' => 'active',
                'message' => $this->resolveSuccessMessage($form),
            ];
        }

        // Double opt-in flow (rate-limit verification email to once per 10 minutes)
        $recentlySent = $pivot && $pivot->confirm_sent_at && $pivot->confirm_sent_at->gt(now()->subMinutes(10));
        $token = ($pivot && $pivot->confirm_token) ? $pivot->confirm_token : Str::random(48);

        $pivot = NewsletterContactList::updateOrCreate(
            ['contact_id' => $contact->id, 'list_id' => $list->id],
            [
                'status' => 'pending',
                'source' => 'form',
                'form_id' => $form->id,
                'confirm_token' => $token,
                'consent_ip' => $ip,
            ]
        );

        if (! $recentlySent) {
            $this->sendVerificationEmail($contact, $token);
            $pivot->update(['confirm_sent_at' => now()]);
        }

        return [
            'status' => 'pending',
            'message' => (string) $this->settings->get('adm_newsletter_msg_check_email'),
        ];
    }

    public function confirm(string $token): array
    {
        $pivot = NewsletterContactList::with(['contact', 'list'])
            ->where('confirm_token', $token)
            ->first();

        if (! $pivot || ($pivot->confirm_sent_at && $pivot->confirm_sent_at->lt(now()->subDays(7)))) {
            return [
                'ok' => false,
                'message' => (string) $this->settings->get('adm_newsletter_msg_invalid'),
                'redirect' => null,
            ];
        }

        $pivot->update([
            'status' => 'active',
            'confirmed_at' => now(),
            'confirm_token' => null,
        ]);

        if ($pivot->contact) {
            NewsletterSuppression::where('email', $pivot->contact->email)->delete();
            $this->notifySlack("সাবস্ক্রাইবার কনফার্মড: {$pivot->contact->email} ({$pivot->list?->name})");
        }

        $redirect = trim((string) $this->settings->get('adm_newsletter_confirmation_page', ''));

        return [
            'ok' => true,
            'message' => (string) $this->settings->get('adm_newsletter_msg_confirmed'),
            'redirect' => $redirect !== '' ? $redirect : null,
        ];
    }

    public function unsubscribe(string $token): bool
    {
        $contact = NewsletterContact::where('unsubscribe_token', $token)->first();
        if (! $contact) {
            return false;
        }

        NewsletterSuppression::firstOrCreate(
            ['email' => $contact->email],
            ['reason' => 'unsubscribed', 'created_at' => now()]
        );

        return true;
    }

    protected function sendVerificationEmail(NewsletterContact $contact, string $token): void
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $confirmUrl = $baseUrl.'/newsletter/confirm/'.$token;

        $subject = (string) $this->settings->get('adm_newsletter_verification_subject');
        $body = (string) $this->settings->get('adm_newsletter_verification_body');

        $displayName = $contact->name ?: 'বন্ধু';
        $body = str_replace(
            ['%name|বন্ধু%', '%name%', '%confirm_url%'],
            [e($displayName), e($contact->name ?: ''), e($confirmUrl)],
            $body
        );

        $this->mailer->send(
            $contact->email,
            $contact->name,
            $subject,
            $body
        );
    }

    protected function resolveSuccessMessage(NewsletterForm $form): string
    {
        if (! empty($form->success_message)) {
            return $form->success_message;
        }
        if ($form->list && ! empty($form->list->subscription_message)) {
            return $form->list->subscription_message;
        }

        return (string) $this->settings->get('adm_newsletter_msg_subscribed');
    }

    protected function verifyRecaptchaIfEnabled(?string $token, ?string $ip): void
    {
        if ($this->settings->get('adm_newsletter_recaptcha_enabled') !== 'yes') {
            return;
        }

        $encryptedSecret = (string) Setting::get('adm_newsletter_recaptcha_secret', '');
        if ($encryptedSecret === '') {
            return;
        }

        try {
            $secret = Crypt::decryptString($encryptedSecret);
        } catch (\Throwable $e) {
            return;
        }

        if (empty($token)) {
            throw ValidationException::withMessages([
                'email' => 'reCAPTCHA যাচাইকরণ ব্যর্থ হয়েছে।',
            ]);
        }

        $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ]);

        $data = $response->json();
        $minScore = (float) $this->settings->get('adm_newsletter_recaptcha_min_score', '0.5');

        if (empty($data['success']) || (($data['score'] ?? 1.0) < $minScore)) {
            throw ValidationException::withMessages([
                'email' => 'স্প্যাম সুরক্ষা যাচাইকরণ ব্যর্থ হয়েছে।',
            ]);
        }
    }

    public function notifySlack(string $message, string $type = 'subscribe'): void
    {
        if ($this->settings->get('adm_newsletter_slack_enabled') !== 'yes') {
            return;
        }

        $settingKey = $type === 'campaign'
            ? 'adm_newsletter_slack_notify_campaign'
            : 'adm_newsletter_slack_notify_subscribe';

        if ($this->settings->get($settingKey, 'yes') !== 'yes') {
            return;
        }

        $webhook = (string) $this->settings->get('adm_newsletter_slack_webhook_url', '');
        if ($webhook === '' || ! str_starts_with($webhook, 'https://hooks.slack.com/')) {
            return;
        }

        try {
            Http::timeout(4)->post($webhook, ['text' => $message]);
        } catch (\Throwable $e) {
            // Never break user flow on Slack failure
        }
    }
}

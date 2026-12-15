<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class NewsletterDispatcher
{
    public function __construct(
        protected NewsletterSettings $settings,
        protected NewsletterMailer $mailer,
        protected CampaignService $campaignService,
        protected SubscriptionService $subscriptionService
    ) {}

    public function tick(bool $runSweep = true): array
    {
        $startedAt = microtime(true);
        $summary = ['swept' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];

        Setting::set('adm_newsletter_last_tick_at', now()->toIso8601String());

        // 1. Guide publish sweep
        if ($runSweep && class_exists(GuideNewsletterService::class)) {
            $summary['swept'] = app(GuideNewsletterService::class)->sweep();
        }

        // 2. Mark stuck 'sending' rows (> 10 mins) as failed (uncertain)
        NewsletterRecipient::where('status', 'sending')
            ->where('claimed_at', '<', now()->subMinutes(10))
            ->update([
                'status' => 'failed',
                'error' => 'অনিশ্চিত: পাঠানোর মাঝে সংযোগ বিচ্ছিন্ন হয়েছে (মেইল হয়তো চলে গেছে)।',
                'updated_at' => now(),
            ]);

        // 3. Start due scheduled campaigns
        $dueCampaigns = NewsletterCampaign::where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        foreach ($dueCampaigns as $campaign) {
            $this->campaignService->populateRecipients($campaign, false);
            $campaign->update([
                'status' => 'running',
                'started_at' => $campaign->started_at ?? now(),
            ]);
        }

        // 4. Local safety guard: never send real campaign emails outside production/testing
        if (! app()->environment(['production', 'testing'])) {
            return $summary;
        }

        $perMinute = max(1, (int) $this->settings->get('adm_newsletter_per_minute', 20));
        $perDay = max(1, (int) $this->settings->get('adm_newsletter_per_day', 400));
        $baseUrl = rtrim((string) config('app.url'), '/');

        // 5. Process running campaigns
        $running = NewsletterCampaign::where('status', 'running')->orderBy('id')->get();

        foreach ($running as $campaign) {
            while ((microtime(true) - $startedAt) < 20.0) {
                $sentLastMinute = NewsletterRecipient::where('status', 'sent')
                    ->where('sent_at', '>=', now()->subMinute())
                    ->count();
                if ($sentLastMinute >= $perMinute) {
                    break 2;
                }

                $sentLastDay = NewsletterRecipient::where('status', 'sent')
                    ->where('sent_at', '>=', now()->subDay())
                    ->count();
                if ($sentLastDay >= $perDay) {
                    break 2;
                }

                $candidate = NewsletterRecipient::where('campaign_id', $campaign->id)
                    ->where('status', 'queued')
                    ->where(function ($q) {
                        $q->whereNull('next_attempt_at')
                            ->orWhere('next_attempt_at', '<=', now());
                    })
                    ->orderBy('id')
                    ->first();

                if (! $candidate) {
                    break;
                }

                // Atomic claim
                $claimed = DB::table('newsletter_recipients')
                    ->where('id', $candidate->id)
                    ->where('status', 'queued')
                    ->update([
                        'status' => 'sending',
                        'claimed_at' => now(),
                        'updated_at' => now(),
                    ]);

                if ($claimed !== 1) {
                    continue;
                }

                // Re-check suppression right before sending
                if (NewsletterSuppression::where('email', $candidate->email)->exists()) {
                    $candidate->update(['status' => 'skipped', 'error' => 'Suppressed']);
                    $summary['skipped']++;

                    continue;
                }

                try {
                    $contact = $candidate->contact;
                    $unsubToken = $contact?->unsubscribe_token ?? '';
                    $unsubUrl = $unsubToken !== '' ? ($baseUrl.'/newsletter/unsubscribe/'.$unsubToken) : '';
                    $pixelUrl = $baseUrl.'/api/newsletter/open/'.$candidate->track_token.'.gif';

                    $wrapped = $this->campaignService->wrapWithPreheader(
                        (string) $campaign->body_html,
                        (string) $campaign->preheader,
                        $pixelUrl,
                        $unsubUrl
                    );
                    $personalized = $this->campaignService->renderPersonalized(
                        $wrapped,
                        $contact,
                        $candidate->email,
                        $candidate->name,
                        $unsubUrl
                    );
                    $inlined = $this->campaignService->inlineCss($personalized);

                    $this->mailer->send(
                        $candidate->email,
                        $candidate->name,
                        $campaign->subject ?: $campaign->title,
                        $inlined,
                        null,
                        $campaign->from_email,
                        $campaign->from_name,
                        $campaign->reply_to,
                        $unsubUrl !== '' ? ($baseUrl.'/api/newsletter/unsubscribe/'.$unsubToken) : null
                    );

                    $candidate->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                        'error' => null,
                    ]);
                    $summary['sent']++;
                } catch (\Throwable $e) {
                    $this->handleSendFailure($campaign, $candidate, $e);
                    $summary['failed']++;
                    if ($campaign->fresh()->status === 'paused') {
                        break;
                    }
                }
            }

            // 6. Complete campaign if no queued/sending left
            $remaining = NewsletterRecipient::where('campaign_id', $campaign->id)
                ->whereIn('status', ['queued', 'sending'])
                ->count();

            if ($remaining === 0 && $campaign->fresh()->status === 'running') {
                $campaign->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
                $this->subscriptionService->notifySlack("ক্যাম্পেইন সম্পন্ন হয়েছে: {$campaign->title}", 'campaign');
            }
        }

        return $summary;
    }

    protected function handleSendFailure(NewsletterCampaign $campaign, NewsletterRecipient $recipient, \Throwable $e): void
    {
        $msg = $e->getMessage();
        $attempts = $recipient->attempts + 1;

        // Daily limit exceeded (Gmail 550 5.4.5)
        if (str_contains($msg, '5.4.5') || stripos($msg, 'Daily user sending limit') !== false) {
            $recipient->update([
                'status' => 'queued',
                'next_attempt_at' => now()->addHours(24),
                'error' => mb_substr($msg, 0, 500),
            ]);

            return;
        }

        // Auth or connection failure -> pause campaign
        if (stripos($msg, 'Failed to authenticate') !== false || stripos($msg, '535') !== false || stripos($msg, 'Connection refused') !== false) {
            $recipient->update([
                'status' => 'queued',
                'error' => mb_substr($msg, 0, 500),
            ]);
            $campaign->update(['status' => 'paused']);
            $this->subscriptionService->notifySlack("⚠️ ক্যাম্পেইন পজ করা হয়েছে (SMTP ত্রুটি): {$campaign->title}", 'campaign');

            return;
        }

        // Permanent bounce (550 5.1.x)
        if (str_contains($msg, '5.1.1') || str_contains($msg, '5.1.0') || str_contains($msg, 'User unknown')) {
            $recipient->update([
                'status' => 'failed',
                'attempts' => $attempts,
                'error' => mb_substr($msg, 0, 500),
            ]);
            NewsletterSuppression::firstOrCreate(
                ['email' => $recipient->email],
                ['reason' => 'bounced', 'created_at' => now()]
            );

            return;
        }

        // Temporary 4xx error -> backoff 5m, 30m, 2h, then failed
        if (preg_match('/\b4\d{2}\b/', $msg) && $attempts <= 3) {
            $delayMinutes = match ($attempts) {
                1 => 5,
                2 => 30,
                default => 120,
            };
            $recipient->update([
                'status' => 'queued',
                'attempts' => $attempts,
                'next_attempt_at' => now()->addMinutes($delayMinutes),
                'error' => mb_substr($msg, 0, 500),
            ]);

            return;
        }

        $recipient->update([
            'status' => 'failed',
            'attempts' => $attempts,
            'error' => mb_substr($msg, 0, 500),
        ]);
    }
}

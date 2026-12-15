<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterContact;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;

class CampaignService
{
    public function __construct(
        protected NewsletterSettings $settings,
        protected NewsletterMailer $mailer
    ) {}

    public function sanitizeBodyHtml(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = preg_replace('/<iframe\b[^>]*>.*?<\/iframe>/is', '', $html) ?? $html;
        $html = preg_replace('/<\/?form\b[^>]*>/is', '', $html) ?? $html;
        $html = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/is', '', $html) ?? $html;

        return trim($html);
    }

    public function inlineCss(string $html): string
    {
        try {
            $inliner = new CssToInlineStyles;

            return $inliner->convert($html);
        } catch (\Throwable $e) {
            return $html;
        }
    }

    public function renderPersonalized(string $html, ?NewsletterContact $contact, string $email, ?string $name, string $unsubscribeUrl): string
    {
        $fields = [
            'name' => $name ?: ($contact?->name ?? ''),
            'email' => $email,
            'unsubscribe_url' => $unsubscribeUrl,
        ];

        foreach (array_keys(SubscriptionService::AVAILABLE_FIELDS) as $f) {
            if (! isset($fields[$f])) {
                $fields[$f] = (string) ($contact?->{$f} ?? '');
            }
        }

        return preg_replace_callback('/%([a-z_]+)(?:\|([^%]*))?%/', function (array $m) use ($fields): string {
            $key = $m[1];
            $fallback = $m[2] ?? '';
            $val = $fields[$key] ?? '';
            if ($val === '' && $fallback !== '') {
                $val = $fallback;
            }

            return e((string) $val);
        }, $html) ?? $html;
    }

    public function populateRecipients(NewsletterCampaign $campaign, bool $onlyNew = false): int
    {
        $listIds = $campaign->lists()->pluck('newsletter_lists.id')->all();
        if (empty($listIds)) {
            return 0;
        }

        $suppressed = NewsletterSuppression::query()
            ->pluck('email')
            ->map(fn ($e) => mb_strtolower(trim((string) $e)))
            ->flip()
            ->all();

        $contacts = NewsletterContact::query()
            ->whereHas('lists', function ($q) use ($listIds) {
                $q->whereIn('newsletter_lists.id', $listIds)
                    ->where('newsletter_contact_list.status', 'active');
            })
            ->get(['id', 'email', 'name']);

        if (! $onlyNew && in_array($campaign->status, ['draft', 'scheduled'], true)) {
            $validEmails = $contacts->pluck('email')
                ->filter(fn ($e) => ! isset($suppressed[mb_strtolower($e)]))
                ->all();

            NewsletterRecipient::where('campaign_id', $campaign->id)
                ->where('status', 'queued')
                ->when(! empty($validEmails), fn ($q) => $q->whereNotIn('email', $validEmails))
                ->delete();
        }

        $now = now();
        $rows = [];
        foreach ($contacts as $c) {
            $email = mb_strtolower(trim($c->email));
            if ($email === '' || isset($suppressed[$email])) {
                continue;
            }
            $rows[] = [
                'campaign_id' => $campaign->id,
                'contact_id' => $c->id,
                'email' => $email,
                'name' => $c->name,
                'status' => 'queued',
                'attempts' => 0,
                'track_token' => Str::random(48),
                'open_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('newsletter_recipients')->insertOrIgnore($chunk);
        }

        return $campaign->recipients()->where('status', 'queued')->count();
    }

    public function sendTest(NewsletterCampaign $campaign, array $emails): void
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $rawBody = $this->wrapWithPreheader((string) $campaign->body_html, (string) $campaign->preheader);

        foreach ($emails as $email) {
            $email = trim((string) $email);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $rendered = $this->renderPersonalized($rawBody, null, $email, 'Test User', $baseUrl.'/newsletter/unsubscribe/test');
            $inlined = $this->inlineCss($rendered);

            $this->mailer->send(
                $email,
                'Test User',
                '[TEST] '.($campaign->subject ?: $campaign->title),
                $inlined,
                null,
                $campaign->from_email,
                $campaign->from_name,
                $campaign->reply_to
            );
        }
    }

    public function wrapWithPreheader(string $bodyHtml, string $preheader = '', string $pixelUrl = '', string $unsubscribeUrl = ''): string
    {
        $pre = $preheader !== ''
            ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">'.e($preheader).'</div>'
            : '';

        $footer = $unsubscribeUrl !== ''
            ? '<div style="margin-top:24px;padding-top:16px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;text-align:center;">আপনি আর এই নিউজলেটার পেতে না চাইলে <a href="'.e($unsubscribeUrl).'" style="color:#0f766e;">এখানে ক্লিক করে আনসাবস্ক্রাইব করুন</a>।</div>'
            : '';

        $pixel = $pixelUrl !== ''
            ? '<img src="'.e($pixelUrl).'" width="1" height="1" alt="" style="display:none;width:1px;height:1px;" />'
            : '';

        return $pre.$bodyHtml.$footer.$pixel;
    }

    public function duplicate(NewsletterCampaign $campaign): NewsletterCampaign
    {
        $copy = $campaign->replicate(['status', 'scheduled_at', 'started_at', 'completed_at']);
        $copy->title = $campaign->title.' (Copy)';
        $copy->status = 'draft';
        $copy->save();

        $copy->lists()->sync($campaign->lists()->pluck('newsletter_lists.id')->all());

        return $copy;
    }
}

<?php

namespace App\Services\Newsletter;

use App\Models\Guide;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterGuideDispatch;
use App\View\Components\NewsletterForm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuideNewsletterService
{
    public function __construct(
        protected NewsletterSettings $settings,
        protected CampaignService $campaignService
    ) {}

    /**
     * Sweep published guides according to configured send_mode (instant or daily_once).
     */
    public function sweep(): int
    {
        $viewSettings = $this->settings->forView();
        $enabled = !empty($viewSettings['blog_enabled']);
        $listIds = array_values(array_filter(array_map('intval', $viewSettings['blog_lists'] ?? [])));
        $sendMode = $viewSettings['blog_send_mode'] ?? 'daily_once';

        if (!$enabled || empty($listIds)) {
            return $this->skipUndispatchedGuides('auto_disabled_or_no_lists');
        }

        if ($sendMode === 'daily_once') {
            $res = $this->runDailyLatestGuide(false);
            return $res['dispatched'] ? 1 : 0;
        }

        // Instant mode: dispatch every newly published guide (with 3/hour safety cap)
        $guides = $this->undispatchedPublishedGuidesQuery()->orderBy('id')->get();
        if ($guides->isEmpty()) {
            return 0;
        }

        $contentMode = $viewSettings['blog_content'] ?? 'full';
        $prefix = (string) ($viewSettings['blog_subject_prefix'] ?? '');
        $sender = $this->settings->senderConfig();
        $processed = 0;

        foreach ($guides as $guide) {
            if (!$this->isMarketLive($guide)) {
                continue;
            }

            $sentLastHour = NewsletterGuideDispatch::where('result', 'sent')
                ->where('created_at', '>=', now()->subHour())
                ->count();

            $this->createCampaignForGuide(
                $guide,
                $listIds,
                $sender,
                $contentMode,
                $prefix,
                $sentLastHour >= 3,
                $sentLastHour >= 3 ? 'rate_limit_over_3_per_hour' : 'auto_blog_publish'
            );
            $processed++;
        }

        return $processed;
    }

    /**
     * Daily Automation: Runs once per day after daily_time (Asia/Dhaka) and dispatches
     * the latest published guide created today to the configured contact list(s) as individual emails.
     */
    public function runDailyLatestGuide(bool $force = false): array
    {
        $viewSettings = $this->settings->forView();
        $enabled = !empty($viewSettings['blog_enabled']);
        $listIds = array_values(array_filter(array_map('intval', $viewSettings['blog_lists'] ?? [])));

        if (!$enabled && !$force) {
            return ['dispatched' => false, 'message' => 'অটোমেশন বন্ধ আছে।'];
        }
        if (empty($listIds)) {
            return ['dispatched' => false, 'message' => 'কোনো টার্গেট কন্টাক্ট লিস্ট নির্বাচন করা হয়নি।'];
        }

        $nowDhaka = now('Asia/Dhaka');
        $dailyTime = (string) ($viewSettings['blog_daily_time'] ?? '10:00');
        [$hour, $minute] = array_pad(explode(':', $dailyTime), 2, '00');
        $targetTodayDhaka = $nowDhaka->copy()->setTime((int) $hour, (int) $minute, 0);

        if (!$force && $nowDhaka->lt($targetTodayDhaka)) {
            return ['dispatched' => false, 'message' => "নির্ধারিত সময় ({$dailyTime} Dhaka) এখনো হয়নি।"];
        }

        $todayStartUtc = $nowDhaka->copy()->startOfDay()->utc();
        $todayEndUtc = $nowDhaka->copy()->endOfDay()->utc();

        if (!$force) {
            $alreadySentToday = NewsletterGuideDispatch::where('result', 'sent')
                ->where('reason', 'daily_guide_automation')
                ->whereBetween('created_at', [$todayStartUtc, $todayEndUtc])
                ->exists();

            if ($alreadySentToday) {
                return ['dispatched' => false, 'message' => 'আজকের দৈনিক গাইড নিউজলেটার ইতিমধ্যে পাঠানো হয়েছে।'];
            }
        }

        // Find the latest published undispatched guide created today (Asia/Dhaka)
        $latestToday = $this->undispatchedPublishedGuidesQuery()
            ->whereBetween('created_at', [$todayStartUtc, $todayEndUtc])
            ->orderByDesc('id')
            ->first();

        // When manually forced, fall back to latest undispatched published guide overall
        $guide = $latestToday;
        if (!$guide && $force) {
            $guide = $this->undispatchedPublishedGuidesQuery()
                ->orderByDesc('id')
                ->first();
        }

        if (!$guide) {
            return ['dispatched' => false, 'message' => 'পাঠানোর মতো কোনো নতুন প্রকাশিত গাইড পাওয়া যায়নি।'];
        }

        if (!$this->isMarketLive($guide)) {
            return ['dispatched' => false, 'message' => 'এই গাইডের মার্কেট এখনো লাইভ নয়।'];
        }

        $contentMode = $viewSettings['blog_content'] ?? 'full';
        $prefix = (string) ($viewSettings['blog_subject_prefix'] ?? '');
        $sender = $this->settings->senderConfig();

        $campaign = $this->createCampaignForGuide(
            $guide,
            $listIds,
            $sender,
            $contentMode,
            $prefix,
            false,
            'daily_guide_automation'
        );

        return [
            'dispatched' => true,
            'campaign_id' => $campaign->id,
            'guide_id' => $guide->id,
            'guide_title' => $guide->title,
            'recipients' => $campaign->recipients()->count(),
            'message' => "'{$guide->title}' গাইডটি নিউজলেটার ক্যাম্পেইন হিসেবে তৈরি হয়ে কিউতে যুক্ত হয়েছে।",
        ];
    }

    /**
     * Dispatch a specific guide with optional AI-generated summary HTML and custom CTA HTML.
     */
    public function dispatchGuideWithCustomCta(
        Guide $guide,
        ?string $customCtaHtml = null,
        ?string $customSubject = null,
        bool $force = false,
        ?string $customSummaryHtml = null
    ): array {
        if (!$guide->is_published) {
            return ['dispatched' => false, 'message' => 'গাইডটি এখনো প্রকাশিত নয়।'];
        }

        $alreadyDispatched = NewsletterGuideDispatch::where(function ($q) use ($guide) {
            $q->where('guide_id', $guide->id)
                ->orWhere('slug', $guide->slug);
        })
            ->where('result', 'sent')
            ->exists();

        if ($alreadyDispatched && !$force) {
            return ['dispatched' => false, 'message' => 'এই গাইডের নিউজলেটার ইতিমধ্যে পাঠানো হয়েছে।'];
        }

        $viewSettings = $this->settings->forView();
        $listIds = array_values(array_filter(array_map('intval', $viewSettings['blog_lists'] ?? [])));
        if (empty($listIds)) {
            return ['dispatched' => false, 'message' => 'কোনো টার্গেট কন্টাক্ট লিস্ট নির্বাচন করা হয়নি।'];
        }

        $contentMode = $viewSettings['blog_content'] ?? 'full';
        $prefix = (string) ($viewSettings['blog_subject_prefix'] ?? '');
        $sender = $this->settings->senderConfig();

        $campaign = $this->createCampaignForGuide(
            $guide,
            $listIds,
            $sender,
            $contentMode,
            $prefix,
            false,
            $customCtaHtml ? 'ai_custom_cta_dispatch' : 'manual_guide_dispatch',
            $customCtaHtml,
            $customSubject,
            $customSummaryHtml
        );

        return [
            'dispatched' => true,
            'campaign_id' => $campaign->id,
            'guide_id' => $guide->id,
            'guide_title' => $guide->title,
            'recipients' => $campaign->recipients()->count(),
            'message' => "'{$guide->title}' গাইডটি কাস্টম CTA সহ নিউজলেটার ক্যাম্পেইন হিসেবে কিউতে যুক্ত হয়েছে।",
        ];
    }

    /**
     * Mark all currently published guides as skipped so enabling auto-blog doesn't flood subscribers.
     */
    public function markExistingPublishedAsSkipped(): int
    {
        return $this->skipUndispatchedGuides('auto_enabled_existing_skipped');
    }

    protected function skipUndispatchedGuides(string $reason): int
    {
        $guides = $this->undispatchedPublishedGuidesQuery()->get(['id', 'slug']);
        $count = 0;
        $now = now();

        foreach ($guides as $guide) {
            $inserted = DB::table('newsletter_guide_dispatches')->insertOrIgnore([
                'guide_id' => $guide->id,
                'slug' => $guide->slug,
                'campaign_id' => null,
                'result' => 'skipped',
                'reason' => $reason,
                'created_at' => $now,
            ]);
            $count += $inserted;
        }

        return $count;
    }

    protected function undispatchedPublishedGuidesQuery()
    {
        return Guide::query()
            ->where('is_published', true)
            ->whereNotIn('id', NewsletterGuideDispatch::query()->whereNotNull('guide_id')->select('guide_id'))
            ->whereNotIn('slug', NewsletterGuideDispatch::query()->select('slug'));
    }

    protected function createCampaignForGuide(
        Guide $guide,
        array $listIds,
        array $sender,
        string $contentMode,
        string $subjectPrefix,
        bool $holdAsDraft,
        string $reason,
        ?string $customCtaHtml = null,
        ?string $customSubject = null,
        ?string $customSummaryHtml = null
    ): NewsletterCampaign {
        $bodyHtml = $this->buildGuideEmailHtml($guide, $contentMode, $customCtaHtml, $customSummaryHtml);
        $subject = trim((string) $customSubject) !== ''
            ? trim((string) $customSubject)
            : (trim($subjectPrefix) !== '' ? trim($subjectPrefix) . ' ' . $guide->title : $guide->title);

        $campaign = NewsletterCampaign::create([
            'type' => 'blog',
            'title' => $guide->title,
            'subject' => $subject,
            'preheader' => Str::limit(strip_tags((string) ($guide->excerpt ?: $guide->content)), 120),
            'body_html' => $bodyHtml,
            'from_email' => $sender['from_email'],
            'from_name' => $sender['from_name'],
            'reply_to' => $sender['reply_to'],
            'status' => $holdAsDraft ? 'draft' : 'running',
            'started_at' => $holdAsDraft ? null : now(),
        ]);

        $campaign->lists()->sync($listIds);

        if (!$holdAsDraft) {
            $this->campaignService->populateRecipients($campaign, false);
        }

        $this->recordDispatch(
            $guide,
            $campaign->id,
            $holdAsDraft ? 'held' : 'sent',
            $reason
        );

        return $campaign;
    }

    public function buildGuideEmailHtml(
        Guide $guide,
        string $mode = 'full',
        ?string $customCtaHtml = null,
        ?string $customSummaryHtml = null
    ): string {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $guideUrl = $baseUrl . '/guides/' . $guide->slug;
        $categoryLabels = Guide::getCategoryShortLabels();
        $categoryLabel = $categoryLabels[$guide->category] ?? 'প্রপার্টি গাইড';

        $coverHtml = '';
        if (!empty($guide->cover_image)) {
            $coverUrl = str_starts_with($guide->cover_image, 'http')
                ? $guide->cover_image
                : ($baseUrl . '/' . ltrim($guide->cover_image, '/'));
            $coverHtml = '<div style="margin:0 0 20px 0;"><img src="' . e($coverUrl) . '" alt="' . e($guide->title) . '" style="width:100%;max-width:640px;height:auto;border-radius:12px;display:block;" /></div>';
        }

        $summaryBlock = '';
        if ($mode === 'full') {
            $summaryInner = trim((string) $customSummaryHtml) !== ''
                ? $this->campaignService->sanitizeBodyHtml((string) $customSummaryHtml)
                : '<p style="margin:0;font-size:14.5px;line-height:1.75;color:#1e293b;">'
                    . e($guide->excerpt ?: Str::limit(strip_tags(NewsletterForm::stripShortcodes((string) $guide->content)), 340))
                    . '</p>';

            $summaryBlock = '<table width="100%" cellpadding="18" style="margin:0 0 24px 0;background:#f8fafc;border:1px solid #cbd5e1;border-left:4px solid #059669;border-radius:12px;"><tr><td>'
                . '<div style="font-size:12px;font-weight:bold;color:#047857;letter-spacing:0.4px;margin-bottom:8px;">এক নজরে সারসংক্ষেপ (Quick Summary)</div>'
                . $summaryInner
                . '</td></tr></table>';
        }

        if ($mode === 'excerpt') {
            $bodyContent = '<p style="font-size:16px;line-height:1.8;color:#334155;margin:0 0 18px 0;">'
                . e($guide->excerpt ?: Str::limit(strip_tags(NewsletterForm::stripShortcodes((string) $guide->content)), 300))
                . '</p>';
        } else {
            $cleanFull = NewsletterForm::stripShortcodes((string) $guide->content);
            // Convert root-relative src/href to absolute config('app.url') URLs for email clients
            $cleanFull = preg_replace('/(src|href)=["\']\/(?!\/)([^"\']*)["\']/i', '$1="' . e($baseUrl) . '/$2"', $cleanFull) ?? $cleanFull;
            $bodyContent = $summaryBlock . '<div class="nl-guide-body" style="font-size:15px;line-height:1.85;color:#1e293b;">' . $cleanFull . '</div>';
        }

        $faqHtml = '';
        if ($mode === 'full' && !empty($guide->faqs) && is_array($guide->faqs)) {
            $faqItems = '';
            foreach ($guide->faqs as $faq) {
                $q = trim((string) ($faq['question'] ?? $faq['q'] ?? ''));
                $a = trim((string) ($faq['answer'] ?? $faq['a'] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqItems .= '<div style="margin-bottom:14px;padding:12px 14px;background:#f8fafc;border-left:3px solid #059669;border-radius:6px;">'
                        . '<div style="font-weight:bold;color:#0f172a;margin-bottom:4px;font-size:14px;">প্রশ্ন: ' . e($q) . '</div>'
                        . '<div style="color:#334155;font-size:14px;line-height:1.7;">' . e($a) . '</div>'
                        . '</div>';
                }
            }
            if ($faqItems !== '') {
                $faqHtml = '<div style="margin-top:28px;padding-top:20px;border-top:1px solid #e2e8f0;">'
                    . '<h3 style="font-size:17px;color:#0f172a;margin:0 0 12px 0;">সাধারণ জিজ্ঞাসা (FAQ)</h3>'
                    . $faqItems
                    . '</div>';
            }
        }

        $permalinkBlock = '<div style="margin-top:28px;padding:16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;text-align:center;">'
            . '<div style="font-size:13px;color:#475569;margin-bottom:10px;">ওয়েবসাইটে গাইডটি সংরক্ষণ বা শেয়ার করতে নিচের লিংকে যান:</div>'
            . '<a href="' . e($guideUrl) . '" style="display:inline-block;padding:12px 24px;background:#0f172a;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:10px;font-size:14px;">ওয়েবসাইটে গাইডটি পড়ুন &rarr;</a>'
            . '<div style="margin-top:8px;font-size:11px;word-break:break-all;"><a href="' . e($guideUrl) . '" style="color:#059669;text-decoration:underline;">' . e($guideUrl) . '</a></div>'
            . '</div>';

        $ctaBlock = trim((string) $customCtaHtml) !== ''
            ? $this->campaignService->sanitizeBodyHtml((string) $customCtaHtml)
            : $this->buildCategoryCtaHtml($guide);

        return '<style>'
            . '.nl-guide-body h2{font-size:20px;color:#0f172a;margin:24px 0 10px 0;line-height:1.4;}'
            . '.nl-guide-body h3{font-size:17px;color:#0f172a;margin:20px 0 8px 0;line-height:1.4;}'
            . '.nl-guide-body p{margin:0 0 14px 0;line-height:1.85;color:#334155;}'
            . '.nl-guide-body ul,.nl-guide-body ol{margin:0 0 16px 0;padding-left:22px;color:#334155;}'
            . '.nl-guide-body li{margin-bottom:6px;line-height:1.75;}'
            . '.nl-guide-body table{width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;}'
            . '.nl-guide-body th,.nl-guide-body td{border:1px solid #cbd5e1;padding:8px 10px;text-align:left;}'
            . '.nl-guide-body th{background:#f1f5f9;font-weight:bold;}'
            . '.nl-guide-body blockquote{margin:16px 0;padding:12px 16px;border-left:4px solid #059669;background:#f8fafc;color:#334155;}'
            . '.nl-guide-body a{color:#059669;font-weight:bold;}'
            . '</style>'
            . '<div style="max-width:640px;margin:0 auto;font-family:sans-serif;color:#0f172a;background:#ffffff;">'
            . '<table width="100%" cellpadding="16" style="background:#0f172a;border-radius:12px;margin-bottom:20px;"><tr><td>'
            . '<div style="font-size:12px;color:#34d399;font-weight:bold;letter-spacing:0.5px;">PROPERTYKOI প্রপার্টি গাইড নিউজলেটার</div>'
            . '<div style="font-size:12px;color:#cbd5e1;margin-top:2px;">হ্যালো %name|পাঠক%, আপনার জন্য আজকের বিশেষ প্রপার্টি গাইড</div>'
            . '</td></tr></table>'
            . $coverHtml
            . '<div style="margin-bottom:10px;"><span style="display:inline-block;padding:4px 10px;background:#ecfdf5;color:#047857;border-radius:999px;font-size:12px;font-weight:bold;">' . e($categoryLabel) . '</span></div>'
            . '<h1 style="font-size:24px;line-height:1.35;margin:0 0 16px 0;color:#0f172a;">' . e($guide->title) . '</h1>'
            . $bodyContent
            . $faqHtml
            . $permalinkBlock
            . $ctaBlock
            . '</div>';
    }

    public function buildCategoryCtaHtml(Guide $guide): string
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $waRaw = preg_replace('/[^0-9]/', '', (string) \App\Models\Setting::get('adm_admin_whatsapp_number', ''));
        $ctaUrl = $waRaw !== ''
            ? 'https://wa.me/' . $waRaw . '?text=' . rawurlencode('হ্যালো PropertyKoi, "' . $guide->title . '" গাইডটি পড়ে আপনাদের সার্ভিস সম্পর্কে জানতে চাচ্ছি।')
            : $baseUrl;

        $cat = (string) ($guide->category ?? '');

        if (in_array($cat, ['legal_docs', 'registration_tax', 'land_survey', 'inheritance'], true)) {
            $headline = 'দলিল যাচাই, নামজারি বা লিগ্যাল সাপোর্ট লাগবে?';
            $lead = 'প্রপার্টি কেনা বা রেজিস্ট্রেশনের আগে ভুল দলিল বড় ক্ষতির কারণ হতে পারে। PropertyKoi-এর এক্সপার্ট টিম আপনাকে দিচ্ছে নিরাপদ লিগ্যাল ও পূর্ণাঙ্গ রিয়েল এস্টেট সাপোর্ট:';
        } elseif (in_array($cat, ['construction', 'rajuk_dap'], true)) {
            $headline = 'বিল্ডিং কনস্ট্রাকশন, ডেভেলপমেন্ট বা রাজউক এপ্রুভাল নিয়ে ভাবছেন?';
            $lead = 'প্ল্যান পাস থেকে শুরু করে মানসম্মত কনস্ট্রাকশন ও প্রজেক্ট ডেভেলপমেন্ট — PropertyKoi-এর সাথে ঝামেলামুক্ত সমাধান নিন:';
        } elseif ($cat === 'interior_design') {
            $headline = 'বাজেট-ফ্রেন্ডলি ও আধুনিক ইন্টেরিয়র ডিজাইন করতে চান?';
            $lead = 'ফ্ল্যাট বা অফিসের সম্পূর্ণ ইন্টেরিয়র ডিজাইন, ক্যাবিনেট ও ফিনিশিংয়ের পাশাপাশি PropertyKoi দিচ্ছে সব ধরনের রিয়েল এস্টেট সাপোর্ট:';
        } else {
            $headline = 'নিরাপদে প্রপার্টি কিনতে বা ডেভেলপ করতে চান? এক্সপার্ট সাপোর্ট নিন';
            $lead = 'ফ্ল্যাট/প্লট ক্রয় কনসালটেন্সি থেকে শুরু করে লিগ্যাল, ডেভেলপমেন্ট ও ইন্টেরিয়র — এক ছাদের নিচে PropertyKoi-এর সব সার্ভিস:';
        }

        return '<table width="100%" cellpadding="20" style="margin-top:22px;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:14px;"><tr><td>'
            . '<div style="font-size:11px;font-weight:bold;color:#047857;letter-spacing:0.5px;margin-bottom:6px;">PROPERTYKOI FULL-SERVICE REAL ESTATE SUPPORT</div>'
            . '<h3 style="margin:0 0 8px 0;font-size:18px;color:#064e3b;line-height:1.4;">' . e($headline) . '</h3>'
            . '<p style="margin:0 0 12px 0;font-size:14px;color:#065f46;line-height:1.7;">' . e($lead) . '</p>'
            . '<ul style="margin:0 0 16px 0;padding-left:18px;font-size:13px;color:#064e3b;line-height:1.8;">'
            . '<li><strong>প্রপার্টি ক্রয় কনসালটেন্সি:</strong> ভেরিফাইড ফ্ল্যাট, প্লট ও কমার্শিয়াল প্রপার্টি সোর্সিং</li>'
            . '<li><strong>লিগ্যাল ও দলিল সাপোর্ট:</strong> দলিল যাচাই, খতিয়ান, নামজারি ও রেজিস্ট্রেশন সাপোর্ট</li>'
            . '<li><strong>প্রপার্টি ডেভেলপমেন্ট ও রাজউক এপ্রুভাল:</strong> প্ল্যান পাস, রাজউক অনুমোদন ও প্রজেক্ট ডেভেলপমেন্ট</li>'
            . '<li><strong>কনস্ট্রাকশন ও ইন্টেরিয়র ডিজাইন:</strong> আধুনিক বিল্ডিং কনস্ট্রাকশন ও ইন্টেরিয়র সলিউশন</li>'
            . '</ul>'
            . '<a href="' . e($ctaUrl) . '" style="display:inline-block;padding:12px 24px;background:#059669;color:#ffffff;text-decoration:none;font-weight:bold;border-radius:10px;font-size:14px;">ফ্রি কনসালটেশন নিন / যোগাযোগ করুন &rarr;</a>'
            . '</td></tr></table>';
    }

    protected function isMarketLive(Guide $guide): bool
    {
        $market = strtolower(trim((string) ($guide->market ?? 'bd')));
        if ($market === '' || $market === 'bd' || $market === 'bangladesh') {
            return true;
        }

        return \App\Models\Setting::isTrue("adm_market_{$market}_live", false);
    }

    protected function recordDispatch(Guide $guide, ?int $campaignId, string $result, string $reason): void
    {
        DB::table('newsletter_guide_dispatches')->insertOrIgnore([
            'guide_id' => $guide->id,
            'slug' => $guide->slug,
            'campaign_id' => $campaignId,
            'result' => $result,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}

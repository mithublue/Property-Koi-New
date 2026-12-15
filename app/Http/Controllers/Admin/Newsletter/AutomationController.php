<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Models\NewsletterGuideDispatch;
use App\Models\NewsletterList;
use App\Models\Setting;
use App\Services\Newsletter\GuideNewsletterService;
use App\Services\Newsletter\NewsletterDispatcher;
use App\Services\Newsletter\NewsletterSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function index(NewsletterSettings $settings): View
    {
        $nl = $settings->forView();
        $lists = NewsletterList::orderBy('name')->get();
        $lists->each(fn (NewsletterList $l) => $l->audience_count = $l->activeAudienceCount());

        $dispatches = NewsletterGuideDispatch::with(['guide:id,title,slug', 'campaign:id,title,status'])
            ->orderByDesc('id')
            ->paginate(20);

        $latestPublishedGuide = Guide::where('is_published', true)
            ->orderByDesc('id')
            ->first(['id', 'title', 'slug', 'created_at']);

        $cronKey = Setting::get('adm_cron_secret_key', '');
        $cronUrl = url('/api/cron/newsletter-tick?key=' . $cronKey);

        return view('admin.newsletter.automation', compact(
            'nl',
            'lists',
            'dispatches',
            'latestPublishedGuide',
            'cronUrl'
        ));
    }

    public function update(Request $request, NewsletterSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'blog_enabled' => ['nullable'],
            'blog_send_mode' => ['required', 'in:daily_once,instant'],
            'blog_daily_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'blog_content' => ['required', 'in:full,excerpt'],
            'blog_subject_prefix' => ['nullable', 'string', 'max:120'],
            'blog_lists' => ['nullable', 'array'],
            'blog_lists.*' => ['integer', 'exists:newsletter_lists,id'],
        ]);

        $current = $settings->forView();
        $previousBlogEnabled = !empty($current['blog_enabled']);
        $newBlogEnabled = !empty($validated['blog_enabled']);

        Setting::set('adm_newsletter_blog_enabled', $newBlogEnabled ? 'yes' : 'no');
        Setting::set('adm_newsletter_blog_send_mode', $validated['blog_send_mode']);
        Setting::set('adm_newsletter_blog_daily_time', $validated['blog_daily_time']);
        Setting::set('adm_newsletter_blog_content', $validated['blog_content']);
        Setting::set('adm_newsletter_blog_subject_prefix', trim((string) ($validated['blog_subject_prefix'] ?? '')));
        $listIds = array_values(array_unique(array_map('intval', (array) ($validated['blog_lists'] ?? []))));
        Setting::set('adm_newsletter_blog_lists', json_encode($listIds));

        if (!$previousBlogEnabled && $newBlogEnabled) {
            app(GuideNewsletterService::class)->markExistingPublishedAsSkipped();
        }

        return redirect()
            ->route('admin.newsletter.automation.index')
            ->with('success', 'দৈনিক গাইড অটোমেশন সেটিংস সেভ করা হয়েছে।');
    }

    public function runNow(GuideNewsletterService $guideService, NewsletterDispatcher $dispatcher): RedirectResponse
    {
        $result = $guideService->runDailyLatestGuide(true);

        if (!empty($result['dispatched'])) {
            defer(fn () => $dispatcher->tick(false))->always();

            return redirect()
                ->route('admin.newsletter.automation.index')
                ->with('success', $result['message']);
        }

        return redirect()
            ->route('admin.newsletter.automation.index')
            ->withErrors(['automation' => $result['message']]);
    }
}

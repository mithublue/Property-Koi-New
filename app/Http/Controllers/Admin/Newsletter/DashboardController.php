<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterContact;
use App\Models\NewsletterList;
use App\Models\NewsletterRecipient;
use App\Models\NewsletterSuppression;
use App\Models\Setting;
use App\Services\Newsletter\NewsletterSettings;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(NewsletterSettings $settings): View
    {
        $campaigns = NewsletterCampaign::query()
            ->where('status', '!=', 'draft')
            ->withCount([
                'recipients as sent_count' => fn ($q) => $q->where('status', 'sent'),
                'recipients as queued_count' => fn ($q) => $q->whereIn('status', ['queued', 'sending']),
                'recipients as failed_count' => fn ($q) => $q->where('status', 'failed'),
                'recipients as opened_count' => fn ($q) => $q->where('open_count', '>', 0),
            ])
            ->orderByDesc('id')
            ->paginate(20);

        $lastTickRaw = Setting::get('adm_newsletter_last_tick_at', '');
        $lastTickAt = $lastTickRaw ? Carbon::parse($lastTickRaw) : null;
        $tickHealthy = $lastTickAt && $lastTickAt->gt(now()->subMinutes(5));
        $cronKey = Setting::get('adm_cron_secret_key', '');
        $cronUrl = url('/api/cron/newsletter-tick?key=' . $cronKey);

        $nl = $settings->forView();
        $stats = [
            'subscribers' => NewsletterContact::whereNotIn('email', NewsletterSuppression::query()->select('email'))->count(),
            'lists' => NewsletterList::count(),
            'total_sent' => NewsletterRecipient::where('status', 'sent')->count(),
            'blog_enabled' => !empty($nl['blog_enabled']),
            'blog_mode' => $nl['blog_send_mode'] ?? 'daily_once',
            'blog_time' => $nl['blog_daily_time'] ?? '10:00',
        ];

        return view('admin.newsletter.dashboard', compact(
            'campaigns',
            'lastTickAt',
            'tickHealthy',
            'cronUrl',
            'stats'
        ));
    }
}

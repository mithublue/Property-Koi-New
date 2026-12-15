<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterList;
use App\Models\NewsletterOpen;
use App\Models\NewsletterRecipient;
use App\Services\Newsletter\CampaignService;
use App\Services\Newsletter\NewsletterDispatcher;
use App\Services\Newsletter\NewsletterSettings;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('status', 'all');
        $type = $request->query('type', 'all');
        $search = trim((string) $request->query('q', ''));
        $month = trim((string) $request->query('month', ''));

        $campaigns = NewsletterCampaign::query()
            ->when($tab === 'draft', fn ($q) => $q->where('status', 'draft'))
            ->when($tab === 'published', fn ($q) => $q->where('status', '!=', 'draft'))
            ->when(in_array($type, ['manual', 'blog'], true), fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', "%{$search}%"))
            ->when($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month), function ($q) use ($month) {
                $q->where('created_at', '>=', Carbon::parse($month.'-01')->startOfMonth())
                    ->where('created_at', '<=', Carbon::parse($month.'-01')->endOfMonth());
            })
            ->withCount([
                'recipients as sent_count' => fn ($q) => $q->where('status', 'sent'),
                'recipients as unique_opens_count' => fn ($q) => $q->where('open_count', '>', 0),
            ])
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.newsletter.campaigns.index', compact('campaigns', 'tab', 'type', 'search', 'month'));
    }

    public function create(NewsletterSettings $settings): View
    {
        $sender = $settings->senderConfig();
        $campaign = new NewsletterCampaign([
            'type' => 'manual',
            'status' => 'draft',
            'from_email' => $sender['from_email'],
            'from_name' => $sender['from_name'],
            'reply_to' => $sender['reply_to'],
        ]);
        $lists = NewsletterList::orderBy('name')->get();
        $selectedLists = [];
        $recentGuides = $this->recentGuidesForEditor();

        return view('admin.newsletter.campaigns.edit', compact('campaign', 'lists', 'selectedLists', 'recentGuides'));
    }

    public function store(Request $request, CampaignService $service): RedirectResponse
    {
        $data = $this->validateCampaign($request, $service);
        $data['created_by'] = $request->user()?->id;
        $data['status'] = ! empty($data['scheduled_at']) ? 'scheduled' : 'draft';

        $campaign = NewsletterCampaign::create($data);
        $campaign->lists()->sync(array_map('intval', (array) $request->input('list_ids', [])));
        $service->populateRecipients($campaign, false);

        return redirect()
            ->route('admin.newsletter.campaigns.edit', $campaign)
            ->with('success', 'ক্যাম্পেইন তৈরি হয়েছে।');
    }

    public function edit(NewsletterCampaign $campaign): View
    {
        $lists = NewsletterList::orderBy('name')->get();
        $selectedLists = $campaign->lists()->pluck('newsletter_lists.id')->all();
        $recentGuides = $this->recentGuidesForEditor();

        return view('admin.newsletter.campaigns.edit', compact('campaign', 'lists', 'selectedLists', 'recentGuides'));
    }

    protected function recentGuidesForEditor(): array
    {
        $baseUrl = rtrim((string) config('app.url'), '/');

        return Guide::where('is_published', true)
            ->orderByDesc('id')
            ->limit(15)
            ->get(['id', 'title', 'slug', 'excerpt', 'cover_image'])
            ->map(fn (Guide $g) => [
                'id' => $g->id,
                'title' => $g->title,
                'excerpt' => (string) ($g->excerpt ?? ''),
                'url' => $baseUrl . '/guides/' . $g->slug,
                'cover_url' => !empty($g->cover_image)
                    ? (str_starts_with($g->cover_image, 'http') ? $g->cover_image : ($baseUrl . '/' . ltrim($g->cover_image, '/')))
                    : '',
            ])
            ->all();
    }

    public function update(Request $request, NewsletterCampaign $campaign, CampaignService $service): RedirectResponse
    {
        $locked = ! in_array($campaign->status, ['draft', 'scheduled'], true);

        if ($locked) {
            return redirect()
                ->route('admin.newsletter.campaigns.edit', $campaign)
                ->withErrors(['title' => 'ক্যাম্পেইন পাঠানো শুরু হয়ে গেলে বডি বা লিস্ট পরিবর্তন করা যায় না। বদলাতে চাইলে কপি করুন।']);
        }

        $data = $this->validateCampaign($request, $service);
        if ($campaign->status === 'draft' && ! empty($data['scheduled_at'])) {
            $data['status'] = 'scheduled';
        } elseif ($campaign->status === 'scheduled' && empty($data['scheduled_at'])) {
            $data['status'] = 'draft';
        }

        $campaign->update($data);
        $campaign->lists()->sync(array_map('intval', (array) $request->input('list_ids', [])));
        $service->populateRecipients($campaign, false);

        return redirect()
            ->route('admin.newsletter.campaigns.edit', $campaign)
            ->with('success', 'ক্যাম্পেইন আপডেট হয়েছে।');
    }

    public function sendTest(Request $request, NewsletterCampaign $campaign, CampaignService $service): JsonResponse
    {
        $validated = $request->validate([
            'emails' => ['required', 'string', 'max:500'],
        ]);

        $emails = array_filter(array_map('trim', explode(',', $validated['emails'])));
        if (empty($emails)) {
            return response()->json(['success' => false, 'message' => 'সঠিক ইমেইল লিখুন।'], 422);
        }

        try {
            $service->sendTest($campaign, $emails);

            return response()->json(['success' => true, 'message' => 'টেস্ট ইমেইল পাঠানো হয়েছে।']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateRecipients(NewsletterCampaign $campaign, CampaignService $service): JsonResponse
    {
        if ($campaign->status === 'completed') {
            return response()->json(['success' => false, 'message' => 'সম্পন্ন হওয়া ক্যাম্পেইনের প্রাপক বদলানো যায় না।'], 422);
        }

        $onlyNew = in_array($campaign->status, ['running', 'paused'], true);
        $queuedCount = $service->populateRecipients($campaign, $onlyNew);

        return response()->json([
            'success' => true,
            'message' => "প্রাপক তালিকা আপডেট হয়েছে (Queued: {$queuedCount})।",
            'queued' => $queuedCount,
        ]);
    }

    public function viewRecipients(NewsletterCampaign $campaign): JsonResponse
    {
        $recipients = $campaign->recipients()
            ->orderBy('id')
            ->paginate(30);

        return response()->json($recipients);
    }

    public function openTracking(NewsletterCampaign $campaign): JsonResponse
    {
        $opens = $campaign->recipients()
            ->where('open_count', '>', 0)
            ->with(['opens' => fn ($q) => $q->orderByDesc('opened_at')])
            ->orderByDesc('open_count')
            ->paginate(30);

        return response()->json($opens);
    }

    public function report(Request $request, NewsletterCampaign $campaign): View
    {
        $filter = (string) $request->query('filter', 'all');
        if (!in_array($filter, ['all', 'opened', 'unopened', 'failed'], true)) {
            $filter = 'all';
        }
        $search = trim((string) $request->query('q', ''));

        $sent = $campaign->recipients()->where('status', 'sent')->count();
        $queued = $campaign->recipients()->whereIn('status', ['queued', 'sending'])->count();
        $failed = $campaign->recipients()->where('status', 'failed')->count();
        $skipped = $campaign->recipients()->where('status', 'skipped')->count();
        $uniqueOpens = $campaign->recipients()->where('status', 'sent')->where('open_count', '>', 0)->count();
        $unopened = max(0, $sent - $uniqueOpens);
        $totalOpens = (int) $campaign->recipients()->sum('open_count');
        $openRate = $sent > 0 ? round(($uniqueOpens / $sent) * 100, 2) : 0.0;
        $unopenedRate = $sent > 0 ? round(($unopened / $sent) * 100, 2) : 0.0;

        $stats = compact(
            'sent',
            'queued',
            'failed',
            'skipped',
            'uniqueOpens',
            'unopened',
            'totalOpens',
            'openRate',
            'unopenedRate'
        );

        // Build hourly open timeline (Asia/Dhaka) for visual bar chart
        $openEvents = NewsletterOpen::query()
            ->whereIn('recipient_id', $campaign->recipients()->select('id'))
            ->orderBy('opened_at')
            ->pluck('opened_at');

        $timelineBuckets = [];
        foreach ($openEvents as $ts) {
            $label = Carbon::parse($ts)->timezone('Asia/Dhaka')->format('d M, H:00');
            $timelineBuckets[$label] = ($timelineBuckets[$label] ?? 0) + 1;
        }
        $timeline = array_slice($timelineBuckets, -16, 16, true);
        $timelineMax = !empty($timeline) ? max($timeline) : 1;

        $recipients = $campaign->recipients()
            ->with(['opens' => fn ($q) => $q->orderByDesc('opened_at')])
            ->when($filter === 'opened', fn ($q) => $q->where('open_count', '>', 0))
            ->when($filter === 'unopened', fn ($q) => $q->where('status', 'sent')->where('open_count', 0))
            ->when($filter === 'failed', fn ($q) => $q->where('status', 'failed'))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('email', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('open_count')
            ->orderByDesc('first_opened_at')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.newsletter.campaigns.report', compact(
            'campaign',
            'stats',
            'timeline',
            'timelineMax',
            'recipients',
            'filter',
            'search'
        ));
    }

    public function exportReport(Request $request, NewsletterCampaign $campaign)
    {
        $filter = (string) $request->query('filter', 'all');
        $rows = $campaign->recipients()
            ->with(['opens' => fn ($q) => $q->orderByDesc('opened_at')])
            ->when($filter === 'opened', fn ($q) => $q->where('open_count', '>', 0))
            ->when($filter === 'unopened', fn ($q) => $q->where('status', 'sent')->where('open_count', 0))
            ->when($filter === 'failed', fn ($q) => $q->where('status', 'failed'))
            ->orderByDesc('open_count')
            ->get();

        $filename = "campaign-{$campaign->id}-{$filter}-report.csv";

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Status', 'Open Count', 'First Opened (Dhaka)', 'All Open Timestamps (Dhaka)', 'Error']);
            foreach ($rows as $r) {
                $timestamps = $r->opens->map(fn ($o) => $o->opened_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i:s'))->filter()->implode(' | ');
                fputcsv($out, [
                    $r->name ?? '',
                    $r->email,
                    $r->status,
                    $r->open_count,
                    $r->first_opened_at?->timezone('Asia/Dhaka')->format('Y-m-d H:i:s') ?? '',
                    $timestamps,
                    $r->error ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function sendNow(NewsletterCampaign $campaign, CampaignService $service): RedirectResponse
    {
        if (in_array($campaign->status, ['completed', 'cancelled'], true)) {
            return back()->withErrors(['status' => 'এই ক্যাম্পেইনটি আর পাঠানো যাবে না।']);
        }

        $service->populateRecipients($campaign, in_array($campaign->status, ['running', 'paused'], true));
        $campaign->update([
            'status' => 'running',
            'started_at' => $campaign->started_at ?? now(),
        ]);

        defer(fn () => app(NewsletterDispatcher::class)->tick())->always();

        return redirect()
            ->route('admin.newsletter.campaigns.edit', $campaign)
            ->with('success', 'ক্যাম্পেইন পাঠানো শুরু হয়েছে!');
    }

    public function pause(NewsletterCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === 'running') {
            $campaign->update(['status' => 'paused']);
        }

        return back()->with('success', 'ক্যাম্পেইন পজ করা হয়েছে।');
    }

    public function resume(NewsletterCampaign $campaign): RedirectResponse
    {
        if ($campaign->status === 'paused') {
            $campaign->update(['status' => 'running']);
            defer(fn () => app(NewsletterDispatcher::class)->tick())->always();
        }

        return back()->with('success', 'ক্যাম্পেইন পুনরায় চালু হয়েছে।');
    }

    public function cancel(NewsletterCampaign $campaign): RedirectResponse
    {
        if (! in_array($campaign->status, ['completed', 'cancelled'], true)) {
            $campaign->update(['status' => 'cancelled']);
            NewsletterRecipient::where('campaign_id', $campaign->id)
                ->where('status', 'queued')
                ->update(['status' => 'skipped']);
        }

        return back()->with('success', 'ক্যাম্পেইন বাতিল করা হয়েছে।');
    }

    public function retryFailed(NewsletterCampaign $campaign): RedirectResponse
    {
        $count = NewsletterRecipient::where('campaign_id', $campaign->id)
            ->where('status', 'failed')
            ->update([
                'status' => 'queued',
                'attempts' => 0,
                'next_attempt_at' => null,
                'error' => null,
            ]);

        if ($count > 0 && $campaign->status === 'completed') {
            $campaign->update(['status' => 'running', 'completed_at' => null]);
        }

        defer(fn () => app(NewsletterDispatcher::class)->tick())->always();

        return back()->with('success', "{$count}টি ব্যর্থ ইমেইল পুনরায় কিউতে দেওয়া হয়েছে।");
    }

    public function duplicate(NewsletterCampaign $campaign, CampaignService $service): RedirectResponse
    {
        $copy = $service->duplicate($campaign);

        return redirect()
            ->route('admin.newsletter.campaigns.edit', $copy)
            ->with('success', 'ক্যাম্পেইন কপি করা হয়েছে।');
    }

    public function bulkAction(Request $request, CampaignService $service): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:delete_draft,copy,cancel'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $campaigns = NewsletterCampaign::whereIn('id', $validated['ids'])->get();
        foreach ($campaigns as $c) {
            if ($validated['action'] === 'delete_draft' && $c->status === 'draft') {
                $c->delete();
            } elseif ($validated['action'] === 'copy') {
                $service->duplicate($c);
            } elseif ($validated['action'] === 'cancel' && ! in_array($c->status, ['completed', 'cancelled'], true)) {
                $c->update(['status' => 'cancelled']);
            }
        }

        return back()->with('success', 'বাল্ক অ্যাকশন সম্পন্ন হয়েছে।');
    }

    protected function validateCampaign(Request $request, CampaignService $service): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'preheader' => ['nullable', 'string', 'max:255'],
            'body_html' => ['nullable', 'string'],
            'from_email' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'reply_to' => ['required', 'email', 'max:255'],
            'scheduled_at_dhaka' => ['nullable', 'date'],
        ]);

        $scheduledAt = null;
        if (! empty($validated['scheduled_at_dhaka'])) {
            $scheduledAt = Carbon::parse($validated['scheduled_at_dhaka'], 'Asia/Dhaka')->utc();
        }

        return [
            'title' => $validated['title'],
            'subject' => trim((string) ($validated['subject'] ?? '')) ?: $validated['title'],
            'preheader' => $validated['preheader'] ?? null,
            'body_html' => $service->sanitizeBodyHtml((string) ($validated['body_html'] ?? '')),
            'from_email' => $validated['from_email'],
            'from_name' => $validated['from_name'],
            'reply_to' => $validated['reply_to'],
            'scheduled_at' => $scheduledAt,
        ];
    }
}

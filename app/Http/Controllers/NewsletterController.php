<?php

namespace App\Http\Controllers;

use App\Models\Guide;
use App\Models\NewsletterContact;
use App\Models\NewsletterForm;
use App\Models\NewsletterOpen;
use App\Models\NewsletterRecipient;
use App\Models\Setting;
use App\Services\Newsletter\GuideNewsletterService;
use App\Services\Newsletter\NewsletterDispatcher;
use App\Services\Newsletter\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function subscribePage(): View
    {
        $form = NewsletterForm::where('status', 'published')
            ->orderBy('id')
            ->first();

        $recentGuides = Guide::where('is_published', true)
            ->orderByDesc('id')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'cover_image', 'reading_time_min']);

        $seo = [
            'title' => 'নিউজলেটার সাবস্ক্রাইব করুন — PropertyKoi',
            'description' => 'বাংলাদেশে ফ্ল্যাট ও জমি ক্রয়, দলিল ও লিগ্যাল গাইড, রাজউক অনুমোদন, কনস্ট্রাকশন ও ইন্টেরিয়র ডিজাইনের দৈনিক গাইড সরাসরি আপনার ইনবক্সে পান।',
            'canonical' => route('newsletter.subscribe'),
        ];

        return view('pages.newsletter.subscribe', compact('form', 'recentGuides', 'seo'));
    }

    public function iframeForm(string $key): View|Response
    {
        $form = NewsletterForm::where('public_key', $key)
            ->where('status', 'published')
            ->first();

        if (! $form) {
            return response('', 404);
        }

        return view('pages.newsletter.iframe-form', compact('form'));
    }

    public function submit(Request $request, string $key, SubscriptionService $service): JsonResponse
    {
        $form = NewsletterForm::with('list')
            ->where('public_key', $key)
            ->where('status', 'published')
            ->first();

        if (! $form) {
            return response()->json([
                'success' => false,
                'message' => 'ফর্মটি পাওয়া যায়নি।',
            ], 404);
        }

        try {
            $result = $service->subscribe($form, $request->all(), $request->ip());

            return response()->json([
                'success' => true,
                'status' => $result['status'],
                'message' => $result['message'],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Newsletter form submit failed', [
                'form_key' => $key,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'সাবস্ক্রিপশন প্রসেস করতে সাময়িক সমস্যা হয়েছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।',
            ], 500);
        }
    }

    public function confirm(string $token, SubscriptionService $service): View|RedirectResponse
    {
        $result = $service->confirm($token);

        if ($result['ok'] && ! empty($result['redirect'])) {
            return redirect()->away($result['redirect']);
        }

        return view('pages.newsletter.confirmed', $result);
    }

    public function unsubscribePage(string $token): View
    {
        $contact = NewsletterContact::where('unsubscribe_token', $token)->first();

        return view('pages.newsletter.unsubscribe', [
            'token' => $token,
            'valid' => (bool) $contact,
            'email' => $contact?->email,
            'done' => false,
        ]);
    }

    public function unsubscribeSubmit(string $token, SubscriptionService $service): View
    {
        $ok = $service->unsubscribe($token);

        return view('pages.newsletter.unsubscribe', [
            'token' => $token,
            'valid' => $ok,
            'email' => null,
            'done' => $ok,
        ]);
    }

    public function oneClickUnsubscribe(string $token, SubscriptionService $service): Response
    {
        $ok = $service->unsubscribe($token);

        return response($ok ? 'Unsubscribed' : 'Not found', $ok ? 200 : 404);
    }

    public function openPixel(string $token): Response
    {
        $recipient = NewsletterRecipient::where('track_token', $token)->first();
        if ($recipient) {
            $now = now();
            $recipient->increment('open_count');
            if (! $recipient->first_opened_at) {
                $recipient->update(['first_opened_at' => $now]);
            }
            NewsletterOpen::create([
                'recipient_id' => $recipient->id,
                'opened_at' => $now,
            ]);
        }

        // 1x1 transparent GIF
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        return response($gif, 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function cronTick(Request $request, NewsletterDispatcher $dispatcher): JsonResponse
    {
        $expected = (string) Setting::get('adm_cron_secret_key', '');
        $provided = (string) $request->query('key', '');

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $summary = $dispatcher->tick();

        return response()->json([
            'success' => true,
            'summary' => $summary,
        ]);
    }

    public function apiDispatchGuide(Request $request, GuideNewsletterService $guideService, NewsletterDispatcher $dispatcher): JsonResponse
    {
        $validated = $request->validate([
            'guide_id' => ['nullable', 'integer', 'exists:guides,id'],
            'slug' => ['nullable', 'string', 'max:255'],
            'summary_html' => ['nullable', 'string', 'max:10000'],
            'cta_html' => ['nullable', 'string', 'max:20000'],
            'subject' => ['nullable', 'string', 'max:255'],
            'force' => ['nullable', 'boolean'],
        ]);

        $guide = !empty($validated['guide_id'])
            ? Guide::find($validated['guide_id'])
            : (!empty($validated['slug']) ? Guide::where('slug', $validated['slug'])->first() : Guide::where('is_published', true)->orderByDesc('id')->first());

        if (!$guide) {
            return response()->json(['success' => false, 'message' => 'গাইড পাওয়া যায়নি।'], 404);
        }

        $result = $guideService->dispatchGuideWithCustomCta(
            $guide,
            $validated['cta_html'] ?? null,
            $validated['subject'] ?? null,
            (bool) ($validated['force'] ?? false),
            $validated['summary_html'] ?? null
        );

        if (!empty($result['dispatched'])) {
            defer(fn () => $dispatcher->tick(false))->always();
        }

        return response()->json(array_merge(['success' => !empty($result['dispatched'])], $result), !empty($result['dispatched']) ? 200 : 422);
    }
}

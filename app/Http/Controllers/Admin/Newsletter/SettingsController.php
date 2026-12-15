<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Services\Newsletter\NewsletterMailer;
use App\Services\Newsletter\NewsletterSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class SettingsController extends Controller
{
    public function update(Request $request, NewsletterSettings $settings): RedirectResponse
    {
        $validated = $request->validate([
            'smtp_mode' => ['required', 'in:inherit,custom'],
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:500'],
            'from_email' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'reply_to' => ['required', 'email', 'max:255'],
            'confirmation_page' => ['nullable', 'string', 'max:500'],
            'msg_subscribed' => ['nullable', 'string', 'max:1000'],
            'msg_check_email' => ['nullable', 'string', 'max:1000'],
            'msg_already_subscribed' => ['nullable', 'string', 'max:1000'],
            'msg_confirmed' => ['nullable', 'string', 'max:1000'],
            'msg_invalid' => ['nullable', 'string', 'max:1000'],
            'verification_subject' => ['nullable', 'string', 'max:255'],
            'verification_body' => ['nullable', 'string', 'max:10000'],
            'recaptcha_enabled' => ['nullable'],
            'recaptcha_site_key' => ['nullable', 'string', 'max:255'],
            'recaptcha_secret' => ['nullable', 'string', 'max:255'],
            'recaptcha_min_score' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'slack_enabled' => ['nullable'],
            'slack_webhook_url' => ['nullable', 'string', 'max:500'],
            'slack_notify_subscribe' => ['nullable'],
            'slack_notify_campaign' => ['nullable'],
            'blog_enabled' => ['nullable'],
            'blog_lists' => ['nullable', 'array'],
            'blog_lists.*' => ['integer'],
            'blog_content' => ['nullable', 'in:excerpt,full'],
            'per_minute' => ['nullable', 'integer', 'min:1', 'max:500'],
            'per_day' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        try {
            $settings->save($validated);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->to(route('admin.settings.index').'#newsletter')
                ->withErrors(['slack_webhook_url' => $e->getMessage()])
                ->withInput();
        }

        return redirect()
            ->to(route('admin.settings.index').'#newsletter')
            ->with('success', 'নিউজলেটার সেটিংস সফলভাবে সেভ করা হয়েছে!');
    }

    public function testEmail(Request $request, NewsletterMailer $mailer): JsonResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        try {
            $mailer->sendTest($validated['test_email']);

            return response()->json([
                'success' => true,
                'message' => 'টেস্ট ইমেইল সফলভাবে পাঠানো হয়েছে ('.$validated['test_email'].')।',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'ইমেইল পাঠানো যায়নি: '.$e->getMessage(),
            ], 422);
        }
    }
}

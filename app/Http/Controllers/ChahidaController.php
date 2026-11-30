<?php

namespace App\Http\Controllers;

use App\Models\BuyerDemand;
use App\Services\BuyerDemandMatchService;
use App\Services\DemandParserService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChahidaController extends Controller
{
    public function index(): View
    {
        $botUsername = TelegramService::getBotUsername();
        $seo = \App\Services\SeoService::getOgMeta('chahida');

        return view('pages.chahida', [
            'botUsername' => $botUsername,
            'seo'         => $seo,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'buyer_name'        => 'required|string|max:191',
            'buyer_phone'       => 'required|string|max:50',
            'buyer_email'       => 'nullable|email|max:191',
            'property_type'     => 'required|in:land,flat,land_share,commercial,any',
            'preferred_areas'   => 'nullable|array',
            'preferred_blocks'  => 'nullable|array',
            'preferred_facings' => 'nullable|array',
            'min_road_width_ft' => 'nullable|numeric',
            'min_size'          => 'nullable|numeric',
            'max_size'          => 'nullable|numeric',
            'min_budget'        => 'nullable|numeric',
            'max_budget'        => 'nullable|numeric',
            'purpose'           => 'nullable|string|max:100',
            'purchase_timeline' => 'nullable|string|max:100',
            'notify_channels'   => 'nullable|array',
            'telegram_chat_id'  => 'nullable|string|max:100',
            'notes'             => 'nullable|string',
            'criteria_details'  => 'nullable|array',
        ]);

        $channels = $validated['notify_channels'] ?? ['push', 'email'];

        // Strict validation: if email channel is selected, email must be provided!
        if (in_array('email', $channels, true) && empty($validated['buyer_email'])) {
            return back()->withInput()->withErrors([
                'buyer_email' => 'ইমেইল নোটিফিকেশন পেতে হলে অনুগ্রহ করে একটি সঠিক ইমেইল ঠিকানা প্রদান করুন।'
            ]);
        }

        // Collect rich criteria details (Plot & Flat specifications)
        $criteriaDetails = [];
        $criteriaFields = [
            'katha_size_choice', 'corner_plot', 'land_status', 'flat_size_preset',
            'bed_count', 'bath_count', 'floor_preference', 'handover_status',
            'parking_needed', 'budget_preset', 'commercial_type'
        ];
        foreach ($criteriaFields as $f) {
            if ($request->filled($f)) {
                $criteriaDetails[$f] = $request->input($f);
            }
        }
        if ($request->has('amenities') && is_array($request->input('amenities'))) {
            $criteriaDetails['amenities'] = $request->input('amenities');
        }
        if ($request->has('criteria_details') && is_array($request->input('criteria_details'))) {
            $criteriaDetails = array_merge($criteriaDetails, $request->input('criteria_details'));
        }

        $facings = $request->input('preferred_facings');
        if (is_string($facings)) {
            $facings = array_filter(array_map('trim', explode(',', $facings)));
        }
        if (empty($facings)) {
            $facings = ['Any'];
        }

        $teleInput = trim($validated['telegram_chat_id'] ?? '');
        $teleChatId = null;
        $teleUsername = null;
        if (!empty($teleInput)) {
            if (is_numeric($teleInput) || str_starts_with($teleInput, '-')) {
                $teleChatId = $teleInput;
            } else {
                $teleUsername = ltrim($teleInput, '@');
                $resolved = \App\Services\TelegramService::resolveChatIdFromUsername($teleUsername);
                if ($resolved) {
                    $teleChatId = (string) $resolved;
                }
            }
        }

        // Auto-link with previous Telegram connection if user has submitted before with same phone or email
        if (empty($teleChatId)) {
            $prevConnected = BuyerDemand::whereNotNull('telegram_chat_id')
                ->where('telegram_chat_id', '!=', '')
                ->where(function ($q) use ($validated) {
                    $q->where('buyer_phone', $validated['buyer_phone']);
                    if (!empty($validated['buyer_email'])) {
                        $q->orWhere('buyer_email', $validated['buyer_email']);
                    }
                })
                ->latest()
                ->first();

            if ($prevConnected) {
                $teleChatId = $prevConnected->telegram_chat_id;
                $teleUsername = $prevConnected->telegram_username;
            }
        }

        // Enforce maximum demand submissions limit per regular user / guest submitter
        $user = auth()->user();
        $isStaff = $user && ($user->isAdmin() || $user->role === 'agent');

        if (!$isStaff) {
            $maxDemands = (int) \App\Models\Setting::get('adm_max_demands_per_user', 3);
            $userId = $user ? $user->id : null;
            $buyerPhone = $validated['buyer_phone'];
            $buyerEmail = $validated['buyer_email'] ?? null;

            $existingCount = BuyerDemand::countDemandsForSubmitter($userId, $buyerPhone, $buyerEmail, $teleChatId, $teleUsername, onlyActive: true);

            if ($existingCount >= $maxDemands) {
                $msg = "আপনি ইতিমধ্যে সর্বোচ্চ {$maxDemands}টি সক্রিয় চাহিদা সাবমিট করেছেন। নতুন চাহিদা জমা দিতে হলে পূর্বে জমা দেওয়া কোনো একটি চাহিদা মুছে ফেলতে হবে বা ড্যাশবোর্ড থেকে সাময়িক বন্ধ করতে হবে।";
                return back()->withInput()->withErrors([
                    'buyer_phone' => $msg,
                ])->with('demand_limit_reached', true)
                  ->with('max_demands_limit', $maxDemands)
                  ->with('existing_demands_count', $existingCount);
            }
        }

        $demand = BuyerDemand::create([
            'buyer_name'        => $validated['buyer_name'],
            'buyer_phone'       => $validated['buyer_phone'],
            'buyer_email'       => $validated['buyer_email'] ?? null,
            'property_type'     => $validated['property_type'],
            'preferred_areas'   => !empty($validated['preferred_areas']) ? $validated['preferred_areas'] : ['Aftabnagar'],
            'preferred_blocks'  => $validated['preferred_blocks'] ?? [],
            'preferred_facings' => array_values($facings),
            'min_road_width_ft' => !empty($validated['min_road_width_ft']) ? (int) $validated['min_road_width_ft'] : null,
            'min_size'          => $validated['min_size'] ?? null,
            'max_size'          => $validated['max_size'] ?? null,
            'min_budget'        => $validated['min_budget'] ?? null,
            'max_budget'        => $validated['max_budget'] ?? null,
            'purpose'           => $validated['purpose'] ?? 'own_house',
            'purchase_timeline' => $validated['purchase_timeline'] ?? 'within_3_months',
            'notify_channels'   => $channels,
            'telegram_chat_id'  => $teleChatId,
            'telegram_username' => $teleUsername,
            'notes'             => $validated['notes'] ?? null,
            'criteria_details'  => !empty($criteriaDetails) ? $criteriaDetails : null,
            'user_id'           => auth()->id(),
            'status'            => 'active',
        ]);

        $matchNotice = $this->finalizeNewDemand($demand, $channels);

        return redirect()->route('chahida.show', $demand->requirement_code)
            ->with('success', "আপনার চাহিদা সফলভাবে সংরক্ষিত হয়েছে (কোড: {$demand->requirement_code})।{$matchNotice}")
            ->with('just_submitted', true);
    }

    /**
     * Voice-First Chahida Intake: Converts buyer voice recording(s) + transcript/notes
     * into structured fillable BuyerDemand attributes and triggers auto-matching.
     */
    public function storeVoice(Request $request): JsonResponse
    {
        $isEn = app()->getLocale() === 'en';

        $buyerName  = trim((string) $request->input('buyer_name', ''));
        $rawPhone   = trim((string) $request->input('buyer_phone', ''));
        $buyerPhone = str_replace(['০','১','২','৩','৪','৫','৬','৭','৮','৯'], ['0','1','2','3','4','5','6','7','8','9'], $rawPhone);
        $buyerEmail = trim((string) $request->input('buyer_email', ''));

        if (mb_strlen($buyerName) < 2 || mb_strlen($buyerName) > 191) {
            return response()->json([
                'ok'      => false,
                'field'   => 'buyer_name',
                'message' => $isEn ? 'Please enter your name.' : 'অনুগ্রহ করে আপনার নাম লিখুন।',
            ], 422);
        }

        if (mb_strlen(preg_replace('/\D+/', '', $buyerPhone)) < 8) {
            return response()->json([
                'ok'      => false,
                'field'   => 'buyer_phone',
                'message' => $isEn ? 'Please enter a valid WhatsApp number.' : 'সঠিক হোয়াটসঅ্যাপ (WhatsApp) নম্বর দিন।',
            ], 422);
        }

        if ($buyerEmail !== '' && !filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'ok'      => false,
                'field'   => 'buyer_email',
                'message' => $isEn ? 'Please enter a valid email address.' : 'সঠিক ইমেইল ঠিকানা লিখুন।',
            ], 422);
        }

        $voiceNote  = trim((string) $request->input('voice_note', ''));
        $hasPrimary = $request->hasFile('audio') && $request->file('audio')->isValid();
        $extraFiles = $request->file('extra_audios', []);
        if (!is_array($extraFiles)) {
            $extraFiles = [];
        }

        if (!$hasPrimary && empty($extraFiles) && mb_strlen($voiceNote) < 6) {
            return response()->json([
                'ok'      => false,
                'field'   => 'voice',
                'message' => $isEn
                    ? 'Please record a voice message or briefly describe what property you are looking for.'
                    : 'অনুগ্রহ করে মুখে ভয়েস রেকর্ড দিন অথবা সংক্ষেপে লিখে জানান আপনি কেমন প্রপার্টি খুঁজছেন।',
            ], 422);
        }

        // Enforce maximum active demand limit (same as standard form)
        $user = auth()->user();
        $isStaff = $user && ($user->isAdmin() || $user->role === 'agent');
        if (!$isStaff) {
            $maxDemands = (int) \App\Models\Setting::get('adm_max_demands_per_user', 3);
            $existingCount = BuyerDemand::countDemandsForSubmitter(
                $user?->id,
                $buyerPhone,
                $buyerEmail !== '' ? $buyerEmail : null,
                onlyActive: true
            );

            if ($existingCount >= $maxDemands) {
                return response()->json([
                    'ok'      => false,
                    'field'   => 'buyer_phone',
                    'message' => $isEn
                        ? "You have already reached the maximum limit of {$maxDemands} active demands."
                        : "আপনি ইতিমধ্যে সর্বোচ্চ {$maxDemands}টি সক্রিয় চাহিদা জমা দিয়েছেন। নতুন চাহিদা দিতে আগের যেকোনো একটি বন্ধ বা ডিলিট করতে হবে।",
                ], 422);
            }
        }

        // Parse natural language + quick overrides into fillable BuyerDemand fields
        $overrides = [
            'property_type'   => $request->input('property_type'),
            'preferred_areas' => is_array($request->input('preferred_areas')) ? $request->input('preferred_areas') : [],
        ];
        $parsed = DemandParserService::parse($voiceNote, $overrides);

        $reqCode = 'REQ-' . strtoupper(Str::random(6));
        while (BuyerDemand::where('requirement_code', $reqCode)->exists()) {
            $reqCode = 'REQ-' . strtoupper(Str::random(6));
        }

        $primaryPath = null;
        $primarySecs = max(0, min(600, (int) $request->input('secs', 0)));
        if ($hasPrimary) {
            $file = $request->file('audio');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
            if (!in_array($ext, ['webm', 'm4a', 'mp4', 'ogg', 'mp3', 'wav', 'aac', '3gp'], true)) {
                $ext = 'webm';
            }
            $primaryPath = Storage::disk('local')->putFileAs("voice-demands/{$reqCode}", $file, "voice_1.{$ext}");
        }

        $extraClipsMeta = [];
        $extraSecsArr = is_array($request->input('extra_secs')) ? $request->input('extra_secs') : [];
        foreach ($extraFiles as $idx => $ef) {
            if ($idx >= 9 || !$ef || !$ef->isValid() || $ef->getSize() > 40 * 1024 * 1024) {
                continue;
            }
            $ext = strtolower($ef->getClientOriginalExtension() ?: 'webm');
            if (!in_array($ext, ['webm', 'm4a', 'mp4', 'ogg', 'mp3', 'wav', 'aac', '3gp'], true)) {
                $ext = 'webm';
            }
            $stored = Storage::disk('local')->putFileAs("voice-demands/{$reqCode}", $ef, 'voice_' . ($idx + 2) . ".{$ext}");
            $extraClipsMeta[] = [
                'path'     => $stored,
                'duration' => max(0, min(600, (int) ($extraSecsArr[$idx] ?? 0))),
            ];
        }

        $criteriaDetails = array_merge($parsed['criteria_details'], [
            'submission_mode' => 'voice',
            'raw_voice_text'  => $voiceNote !== '' ? $voiceNote : null,
            'voice_clips'     => $extraClipsMeta,
        ]);

        $channels = ['push'];
        if ($buyerEmail !== '') {
            $channels[] = 'email';
        }

        $demand = BuyerDemand::create([
            'requirement_code'   => $reqCode,
            'user_id'            => auth()->id(),
            'buyer_name'         => $buyerName,
            'buyer_phone'        => $buyerPhone,
            'buyer_email'        => $buyerEmail !== '' ? $buyerEmail : null,
            'property_type'      => $parsed['property_type'],
            'preferred_areas'    => $parsed['preferred_areas'],
            'preferred_blocks'   => $parsed['preferred_blocks'],
            'preferred_facings'  => $parsed['preferred_facings'],
            'min_road_width_ft'  => $parsed['min_road_width_ft'],
            'min_size'           => $parsed['min_size'],
            'max_size'           => $parsed['max_size'],
            'min_budget'         => $parsed['min_budget'],
            'max_budget'         => $parsed['max_budget'],
            'purpose'            => $parsed['purpose'],
            'purchase_timeline'  => $parsed['purchase_timeline'],
            'notify_channels'    => $channels,
            'notes'              => $voiceNote !== '' ? $voiceNote : ($isEn ? 'Submitted via Voice Demand' : 'ভয়েস মেসেজের মাধ্যমে চাহিদা জমা দেওয়া হয়েছে।'),
            'voice_audio_path'   => $primaryPath,
            'voice_duration_sec' => $primarySecs,
            'criteria_details'   => $criteriaDetails,
            'status'             => 'active',
        ]);

        $matchNotice = $this->finalizeNewDemand($demand, $channels);
        session()->flash('success', "আপনার চাহিদা সফলভাবে সংরক্ষিত হয়েছে (কোড: {$demand->requirement_code})।{$matchNotice}");
        session()->flash('just_submitted', true);

        return response()->json([
            'ok'       => true,
            'code'     => $demand->requirement_code,
            'redirect' => route('chahida.show', $demand->requirement_code),
        ]);
    }

    /**
     * Shared post-creation matching, receipt confirmation, push notifications, and admin alert.
     */
    private function finalizeNewDemand(BuyerDemand $demand, array $channels): string
    {
        $matches = BuyerDemandMatchService::findMatchingPropertiesForRequirement($demand);
        $matchNotice = '';

        BuyerDemandMatchService::sendDemandReceivedConfirmation($demand, $matches);

        if (!empty($matches)) {
            BuyerDemandMatchService::dispatchDemandNotifications($demand, $matches);
            $matchCount = count($matches);
            $matchNotice = " আমরা ইতিমধ্যে আপনার চাহিদার সাথে মেলে এমন {$matchCount}টি প্রপার্টি খুঁজে পেয়েছি এবং আপনাকে নোটিফিকেশন পাঠিয়েছি!";
        }

        if (in_array('push', $channels, true)) {
            $buyerTitle = '📋 আপনার চাহিদা রিকোয়েস্ট সফলভাবে জমা হয়েছে!';
            $buyerBody  = "রিকোয়ারমেন্ট কোড: #{$demand->requirement_code}। আপনার পছন্দের প্রপার্টি পাওয়া মাত্রই আপনাকে অ্যালার্ট পাঠানো হবে।";
            $buyerUrl   = route('chahida.show', $demand->requirement_code);
            if (!empty($demand->user_id)) {
                $userTokens = \App\Models\FcmDeviceToken::where('user_id', $demand->user_id)->pluck('token');
                foreach ($userTokens as $t) {
                    \App\Services\FcmService::sendToToken($t, $buyerTitle, $buyerBody, $buyerUrl);
                }
            } else {
                \App\Services\FcmService::broadcastPush($buyerTitle, $buyerBody, $buyerUrl);
            }
        }

        \App\Services\FcmService::notifyEvent(
            'adm_fcm_notify_lead_submit',
            '📋 নতুন কাস্টমার চাহিদা/রিকোয়ারমেন্ট জমা!',
            "{$demand->buyer_name} ({$demand->buyer_phone}) নতুন রিকোয়ারমেন্ট জমা দিয়েছেন (কোড: #{$demand->requirement_code})।",
            route('admin.leads.index')
        );
        TelegramService::sendAdminAlert("📋 <b>নতুন কাস্টমার রিকোয়ারমেন্ট!</b>\nনাম: {$demand->buyer_name} ({$demand->buyer_phone})\nটাইপ: {$demand->property_type}\nকোড: #{$demand->requirement_code}");

        return $matchNotice;
    }

    public function show(string $code): View
    {
        $demand = BuyerDemand::where('requirement_code', $code)->firstOrFail();
        $matches = BuyerDemandMatchService::findMatchingPropertiesForRequirement($demand);

        return view('pages.chahida-success', [
            'demand'  => $demand,
            'matches' => $matches,
        ]);
    }

    public function unsubscribe(string $token): View
    {
        $demand = BuyerDemand::where('unsubscribe_token', $token)->first();

        if ($demand) {
            $demand->update(['status' => 'closed']);
        }

        return view('pages.unsubscribe', [
            'demand' => $demand,
        ]);
    }

    public function deleteByToken(string $token)
    {
        $demand = BuyerDemand::where('unsubscribe_token', $token)->first();
        if ($demand) {
            $code = $demand->requirement_code;
            $demand->delete();
            return redirect()->route('chahida.index')
                ->with('success', "আপনার চাহিদা (#{$code}) সফলভাবে মুছে ফেলা হয়েছে! এখন আপনি নতুন চাহিদা জমা দিতে পারবেন।");
        }

        return redirect()->route('chahida.index')
            ->with('info', 'চাহিদা খুঁজে পাওয়া যায়নি অথবা ইতিমধ্যে মুছে ফেলা হয়েছে।');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\SellerVoiceSubmission;
use App\Models\Setting;
use App\Services\FcmService;
use App\Services\SeoService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VoiceSellController extends Controller
{
    /**
     * Display the Voice-First Seller Lead Capture Landing Page.
     */
    public function index(): View
    {
        $seo = SeoService::getOgMeta('sell-by-voice');

        $rawWa = Setting::get('adm_admin_whatsapp_number', Setting::get('admin_whatsapp_number', '01672646242'));
        $waDigits = preg_replace('/\D+/', '', (string) $rawWa);
        if (str_starts_with($waDigits, '0') && strlen($waDigits) === 11) {
            $waDigits = '880' . substr($waDigits, 1);
        } elseif (!str_starts_with($waDigits, '880') && strlen($waDigits) === 10) {
            $waDigits = '880' . $waDigits;
        }

        return view('pages.voice-sell', [
            'seo' => $seo,
            'adminWaDigits' => $waDigits ?: '8801672646242',
            'adminWaDisplay' => $rawWa ?: '01672646242',
        ]);
    }

    /**
     * Phase 1: Receive seller details, voice audio blob, and optional text note.
     */
    public function storeInitial(Request $request): JsonResponse
    {
        // Silent honeypot protection against bots without user friction
        if ($request->filled('website')) {
            return response()->json([
                'ok'  => true,
                'ref' => 'PK-V-00000',
                't'   => 'noop',
            ]);
        }

        $isEn = app()->getLocale() === 'en';

        $name = trim((string) $request->input('seller_name', ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            return response()->json([
                'ok'      => false,
                'field'   => 'seller_name',
                'message' => $isEn ? 'Please enter your name.' : 'আপনার নামটা লিখেন।',
            ], 422);
        }

        $normalizedPhone = $this->normalizeWhatsappNumber((string) $request->input('whatsapp_number', ''));
        if ($normalizedPhone === null) {
            return response()->json([
                'ok'      => false,
                'field'   => 'whatsapp_number',
                'message' => $isEn
                    ? 'Please enter a valid WhatsApp number (e.g. 1711XXXXXX).'
                    : 'WhatsApp নাম্বারটা ঠিকমতো দেন, যেমন 1711XXXXXX।',
            ], 422);
        }

        $email = trim((string) $request->input('email', ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'ok'      => false,
                'field'   => 'email',
                'message' => $isEn ? 'Please enter a valid email address.' : 'সঠিক ইমেইল ঠিকানা লিখেন।',
            ], 422);
        }

        $allowedTypes = ['land', 'flat', 'building', 'commercial', 'land_share', 'other'];
        $propertyType = trim((string) $request->input('property_type', 'other'));
        if (!in_array($propertyType, $allowedTypes, true)) {
            $propertyType = 'other';
        }

        $textNote   = trim((string) $request->input('text_note', ''));
        $secs       = max(0, min(600, (int) $request->input('secs', 0)));
        $mediaCount = max(0, min(23, (int) $request->input('media_count', 0)));
        $hasAudio   = $request->hasFile('audio');

        if ($hasAudio) {
            $audioFile = $request->file('audio');
            if (!$audioFile->isValid() || $audioFile->getSize() > 40 * 1024 * 1024) {
                return response()->json([
                    'ok'      => false,
                    'field'   => 'audio',
                    'message' => $isEn
                        ? 'Audio file is too large (max 40 MB).'
                        : 'অডিও ফাইলটা অনেক বড় (৪০ MB এর বেশি)। ছোট একটা ভয়েস দেন।',
                ], 422);
            }
        }

        if (!$hasAudio && mb_strlen($textNote) < 10 && $mediaCount === 0) {
            return response()->json([
                'ok'      => false,
                'field'   => 'voice',
                'message' => $isEn
                    ? 'Please record a voice note, upload audio, write property details, or attach photos.'
                    : 'ভয়েসে প্রপার্টির কথা বলেন, অথবা নিচের ঘরে একটু লিখে দেন।',
            ], 422);
        }

        if (!$request->boolean('agree')) {
            return response()->json([
                'ok'      => false,
                'field'   => 'agree',
                'message' => $isEn ? 'Please check the consent box before submitting.' : 'পাঠানোর আগে টিক চিহ্নটা দেন।',
            ], 422);
        }

        $refCode = $this->generateUniqueReferenceCode();
        $token   = Str::random(48);

        $audioPath = null;
        if ($hasAudio) {
            $audioFile = $request->file('audio');
            $ext = strtolower($audioFile->getClientOriginalExtension() ?: 'webm');
            if (!in_array($ext, ['webm', 'm4a', 'mp4', 'ogg', 'mp3', 'wav', 'aac', '3gp'], true)) {
                $ext = 'webm';
            }
            $audioPath = Storage::disk('local')->putFileAs(
                "voice-submissions/{$refCode}",
                $audioFile,
                "voice_{$refCode}.{$ext}"
            );
        }

        $submission = SellerVoiceSubmission::create([
            'reference_code'     => $refCode,
            'upload_token'       => $token,
            'property_type'      => $propertyType,
            'seller_name'        => $name,
            'whatsapp_number'    => $normalizedPhone,
            'email'              => $email !== '' ? $email : null,
            'voice_audio_path'   => $audioPath,
            'voice_duration_sec' => $secs,
            'text_note'          => $textNote !== '' ? $textNote : null,
            'media_files'        => [],
            'status'             => 'new',
            'locale'             => app()->getLocale(),
            'ip_address'         => $request->ip(),
            'finalized_at'       => $mediaCount === 0 ? now() : null,
        ]);

        if ($mediaCount === 0) {
            $this->notifyAdmin($submission);
        }

        return response()->json([
            'ok'  => true,
            'ref' => $submission->reference_code,
            't'   => $submission->upload_token,
        ]);
    }

    /**
     * Phase 2: Sequential per-file photo/video/deed/extra-audio upload authenticated by ref + upload_token.
     */
    public function uploadMedia(Request $request): JsonResponse
    {
        $ref     = trim((string) $request->input('ref', ''));
        $token   = trim((string) $request->input('t', ''));
        $rawKind = (string) $request->input('kind', 'photo');
        $kind    = match ($rawKind) {
            'video' => 'video',
            'audio' => 'audio',
            default => 'photo',
        };

        $submission = SellerVoiceSubmission::where('reference_code', $ref)->first();
        if (!$submission || !hash_equals($submission->upload_token, $token)) {
            return response()->json(['ok' => false, 'message' => 'Invalid upload session.'], 403);
        }

        if (!$request->hasFile('file') || !$request->file('file')->isValid()) {
            return response()->json(['ok' => false, 'message' => 'Invalid file.'], 422);
        }

        $file = $request->file('file');
        $maxBytes = match ($kind) {
            'video' => 120 * 1024 * 1024,
            'audio' => 40 * 1024 * 1024,
            default => 15 * 1024 * 1024,
        };
        if ($file->getSize() > $maxBytes) {
            return response()->json(['ok' => false, 'message' => 'File exceeds size limit.'], 422);
        }

        $existingMedia = is_array($submission->media_files) ? $submission->media_files : [];
        $photoCount = collect($existingMedia)->where('kind', 'photo')->count();
        $videoCount = collect($existingMedia)->where('kind', 'video')->count();
        $audioCount = collect($existingMedia)->where('kind', 'audio')->count();

        if ($kind === 'photo' && $photoCount >= 12) {
            return response()->json(['ok' => false, 'message' => 'Maximum 12 photos allowed.'], 422);
        }
        if ($kind === 'video' && $videoCount >= 2) {
            return response()->json(['ok' => false, 'message' => 'Maximum 2 videos allowed.'], 422);
        }
        if ($kind === 'audio' && $audioCount >= 9) {
            return response()->json(['ok' => false, 'message' => 'Maximum 10 voice clips allowed.'], 422);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: match ($kind) {
            'video' => 'mp4',
            'audio' => 'webm',
            default => 'jpg',
        });
        $allowedExt = match ($kind) {
            'video' => ['mp4', 'mov', 'webm', 'mkv', '3gp', 'avi'],
            'audio' => ['webm', 'm4a', 'mp4', 'ogg', 'mp3', 'wav', 'aac', '3gp'],
            default => ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif', 'pdf'],
        };
        if (!in_array($ext, $allowedExt, true)) {
            return response()->json(['ok' => false, 'message' => 'Unsupported file format.'], 422);
        }

        $filename = $kind . '_' . (count($existingMedia) + 1) . '_' . Str::random(6) . '.' . $ext;
        $storedPath = Storage::disk('local')->putFileAs("voice-submissions/{$submission->reference_code}", $file, $filename);

        $item = [
            'path' => $storedPath,
            'kind' => $kind,
            'name' => Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 80) . '.' . $ext,
            'size' => $file->getSize(),
        ];
        if ($kind === 'audio') {
            $item['duration'] = max(0, min(600, (int) $request->input('duration', 0)));
        }

        $existingMedia[] = $item;

        $submission->update(['media_files' => $existingMedia]);

        return response()->json([
            'ok'    => true,
            'count' => count($existingMedia),
        ]);
    }

    /**
     * Phase 3: Mark submission finalized after media uploads finish and notify Admin.
     */
    public function finalize(Request $request): JsonResponse
    {
        $ref   = trim((string) $request->input('ref', ''));
        $token = trim((string) $request->input('t', ''));

        $submission = SellerVoiceSubmission::where('reference_code', $ref)->first();
        if (!$submission || !hash_equals($submission->upload_token, $token)) {
            return response()->json(['ok' => false, 'message' => 'Invalid session.'], 403);
        }

        $wasFinalized = !is_null($submission->finalized_at);
        if (!$wasFinalized) {
            $submission->update(['finalized_at' => now()]);
            $this->notifyAdmin($submission);
        }

        return response()->json([
            'ok'  => true,
            'ref' => $submission->reference_code,
        ]);
    }

    /**
     * Convert Bengali digits (০-৯) to ASCII, strip prefixes, and validate BD or international WhatsApp numbers.
     */
    protected function normalizeWhatsappNumber(string $raw): ?string
    {
        $bn = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $ascii = str_replace($bn, $en, trim($raw));

        $hasExplicitPlus = str_starts_with($ascii, '+');
        $digits = preg_replace('/\D+/', '', $ascii);

        // If user provided an international number explicitly starting with + (non-BD, for NRBs abroad)
        if ($hasExplicitPlus && !str_starts_with($digits, '880')) {
            if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                return '+' . $digits;
            }
            return null;
        }

        // Normalize Bangladeshi number formats: 017..., 88017..., 0088017..., 17...
        $digits = preg_replace('/^(00)?880/', '', $digits);
        $digits = preg_replace('/^0+/', '', $digits);

        if (preg_match('/^1[3-9]\d{8}$/', $digits)) {
            return '+880' . $digits;
        }

        return null;
    }

    protected function generateUniqueReferenceCode(): string
    {
        do {
            $code = 'PK-V-' . random_int(10000, 99999);
        } while (SellerVoiceSubmission::where('reference_code', $code)->exists());

        return $code;
    }

    protected function notifyAdmin(SellerVoiceSubmission $submission): void
    {
        try {
            $hasAudio = !empty($submission->voice_audio_path) ? 'হ্যাঁ (' . $submission->formatted_duration . ')' : 'না (টেক্সট/ছবি)';
            $mediaCount = is_array($submission->media_files) ? count($submission->media_files) : 0;

            FcmService::notifyEvent(
                'adm_fcm_notify_lead_submit',
                "🎙️ নতুন ভয়েস প্রপার্টি সেলস লিড: {$submission->seller_name}",
                "টাইপ: {$submission->property_type_label} | কোড: {$submission->reference_code}",
                route('admin.voice-submissions.index')
            );

            TelegramService::sendAdminAlert(
                "🎙️ <b>নতুন ভয়েস প্রপার্টি বিক্রির রিকোয়েস্ট!</b>\n"
                . "কোড: <code>{$submission->reference_code}</code>\n"
                . "নাম: {$submission->seller_name}\n"
                . "WhatsApp: {$submission->whatsapp_number}\n"
                . "টাইপ: {$submission->property_type_label}\n"
                . "ভয়েস: {$hasAudio} | মিডিয়া/দলিল: {$mediaCount}টি"
            );
        } catch (\Throwable $e) {
            // Never disrupt seller submission UX on notification failures
        }
    }
}

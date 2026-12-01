<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SellerVoiceSubmission;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerRequestApiController extends Controller
{
    /**
     * List or bulk-fetch seller property requests with rich filtering (processed, unprocessed, status, ids, codes).
     */
    public function index(Request $request): JsonResponse
    {
        $query = SellerVoiceSubmission::with('convertedProperty');
        $this->applyFilters($query, $request->all());

        $sort = strtolower((string) $request->query('sort', 'latest'));
        if ($sort === 'oldest' || $sort === 'asc') {
            $query->oldest('id');
        } else {
            $query->latest('id');
        }

        $perPage = min(100, max(1, (int) $request->query('per_page', $request->query('limit', 20))));
        $submissions = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'total'   => $submissions->total(),
            'counts'  => $this->getCounts(),
            'data'    => $submissions->map(fn (SellerVoiceSubmission $s) => $this->formatSubmission($s))->values()->all(),
            'pagination' => [
                'current_page' => $submissions->currentPage(),
                'last_page'    => $submissions->lastPage(),
                'per_page'     => $submissions->perPage(),
            ],
        ]);
    }

    /**
     * Bulk-fetch multiple seller requests by IDs, reference codes, or filter criteria via POST JSON body.
     */
    public function bulkFetch(Request $request): JsonResponse
    {
        $query = SellerVoiceSubmission::with('convertedProperty');
        $this->applyFilters($query, $request->all());

        $sort = strtolower((string) $request->input('sort', 'oldest'));
        if ($sort === 'latest' || $sort === 'desc') {
            $query->latest('id');
        } else {
            $query->oldest('id');
        }

        $limit = min(200, max(1, (int) $request->input('limit', 50)));
        $items = $query->limit($limit)->get();

        return response()->json([
            'success' => true,
            'count'   => $items->count(),
            'counts'  => $this->getCounts(),
            'data'    => $items->map(fn (SellerVoiceSubmission $s) => $this->formatSubmission($s))->values()->all(),
        ]);
    }

    /**
     * Fetch a single seller property request by numeric ID or reference_code (e.g. PK-V-12345).
     */
    public function show(string|int $identifier): JsonResponse
    {
        $submission = $this->findByIdentifier($identifier);
        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Seller request not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatSubmission($submission),
        ]);
    }

    /**
     * Create a new seller property request via API (supports JSON or multipart upload with voice/media files).
     */
    public function store(Request $request): JsonResponse
    {
        $sellerName = trim((string) $request->input('seller_name', ''));
        if (mb_strlen($sellerName) < 2 || mb_strlen($sellerName) > 150) {
            return response()->json([
                'success' => false,
                'field'   => 'seller_name',
                'message' => 'seller_name is required (2-150 characters).',
            ], 422);
        }

        $rawPhone = (string) ($request->input('whatsapp_number') ?? $request->input('phone', ''));
        $normalizedPhone = SellerVoiceSubmission::normalizeWhatsappNumber($rawPhone);
        if ($normalizedPhone === null) {
            return response()->json([
                'success' => false,
                'field'   => 'whatsapp_number',
                'message' => 'A valid Bangladeshi or international WhatsApp number is required.',
            ], 422);
        }

        $email = trim((string) $request->input('email', ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'field'   => 'email',
                'message' => 'Please provide a valid email address.',
            ], 422);
        }

        $allowedTypes = ['land', 'flat', 'building', 'commercial', 'land_share', 'other'];
        $propertyType = trim((string) $request->input('property_type', 'other'));
        if (!in_array($propertyType, $allowedTypes, true)) {
            $propertyType = 'other';
        }

        $allowedStatuses = ['new', 'reviewing', 'converted', 'archived'];
        $status = trim((string) $request->input('status', 'new'));
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'new';
        }

        $refCode = SellerVoiceSubmission::generateUniqueReferenceCode();
        $token   = Str::random(48);

        $audioPath = null;
        if ($request->hasFile('audio') && $request->file('audio')->isValid()) {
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

        $mediaFiles = [];
        $extraAudios = $request->file('extra_audios', []);
        if (!is_array($extraAudios)) {
            $extraAudios = $extraAudios ? [$extraAudios] : [];
        }
        foreach ($extraAudios as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
            $filename = 'audio_' . (count($mediaFiles) + 1) . '_' . Str::random(6) . '.' . $ext;
            $storedPath = Storage::disk('local')->putFileAs("voice-submissions/{$refCode}", $file, $filename);
            $mediaFiles[] = [
                'path'     => $storedPath,
                'kind'     => 'audio',
                'name'     => Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 80) . '.' . $ext,
                'size'     => $file->getSize(),
                'duration' => 0,
            ];
        }

        $otherUploads = $request->file('media', []);
        if (!is_array($otherUploads)) {
            $otherUploads = $otherUploads ? [$otherUploads] : [];
        }
        foreach ($otherUploads as $file) {
            if (!$file || !$file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $kind = in_array($ext, ['mp4', 'mov', 'webm', 'mkv', '3gp', 'avi'], true) ? 'video' : 'photo';
            $filename = $kind . '_' . (count($mediaFiles) + 1) . '_' . Str::random(6) . '.' . $ext;
            $storedPath = Storage::disk('local')->putFileAs("voice-submissions/{$refCode}", $file, $filename);
            $mediaFiles[] = [
                'path' => $storedPath,
                'kind' => $kind,
                'name' => Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 80) . '.' . $ext,
                'size' => $file->getSize(),
            ];
        }

        $aiExtracted = $request->input('ai_extracted_data');
        if (is_string($aiExtracted)) {
            $aiExtracted = json_decode($aiExtracted, true);
        }

        $textNote = trim((string) $request->input('text_note', ''));
        $secs = max(0, min(3600, (int) ($request->input('voice_duration_sec') ?? $request->input('secs', 0))));

        $submission = SellerVoiceSubmission::create([
            'reference_code'        => $refCode,
            'upload_token'          => $token,
            'property_type'         => $propertyType,
            'seller_name'           => $sellerName,
            'whatsapp_number'       => $normalizedPhone,
            'email'                 => $email !== '' ? $email : null,
            'voice_audio_path'      => $audioPath,
            'voice_duration_sec'    => $secs,
            'text_note'             => $textNote !== '' ? $textNote : null,
            'media_files'           => $mediaFiles,
            'ai_summary'            => $request->filled('ai_summary') ? trim((string) $request->input('ai_summary')) : null,
            'ai_extracted_data'     => is_array($aiExtracted) ? $aiExtracted : null,
            'status'                => $status,
            'converted_property_id' => $request->input('converted_property_id'),
            'admin_notes'           => $request->filled('admin_notes') ? trim((string) $request->input('admin_notes')) : null,
            'locale'                => trim((string) $request->input('locale', 'bn')) ?: 'bn',
            'ip_address'            => $request->ip(),
            'finalized_at'          => now(),
        ]);

        if ($request->boolean('notify_telegram', true)) {
            try {
                TelegramService::sendSellerRequestAlert($submission);
            } catch (\Throwable $e) {
                // Non-blocking
            }
        }

        $submission->load('convertedProperty');

        return response()->json([
            'success' => true,
            'message' => "সেলার রিকোয়েস্ট ({$submission->reference_code}) সফলভাবে তৈরি হয়েছে।",
            'data'    => $this->formatSubmission($submission),
        ], 201);
    }

    /**
     * Update a seller property request (status, AI summary/extracted data, converted property link, admin notes, etc.).
     */
    public function update(Request $request, string|int $identifier): JsonResponse
    {
        $submission = $this->findByIdentifier($identifier);
        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Seller request not found.',
            ], 404);
        }

        $validated = $request->validate([
            'status'                => 'nullable|in:new,reviewing,converted,archived',
            'processed'             => 'nullable|boolean',
            'property_type'         => 'nullable|in:land,flat,building,commercial,land_share,other',
            'seller_name'           => 'nullable|string|min:2|max:150',
            'whatsapp_number'       => 'nullable|string|max:30',
            'email'                 => 'nullable|email|max:150',
            'text_note'             => 'nullable|string',
            'ai_summary'            => 'nullable|string',
            'ai_extracted_data'     => 'nullable',
            'converted_property_id' => 'nullable|integer|exists:properties,id',
            'admin_notes'           => 'nullable|string|max:5000',
        ]);

        $updates = [];

        if (array_key_exists('status', $validated) && $validated['status'] !== null) {
            $updates['status'] = $validated['status'];
        } elseif ($request->has('processed')) {
            $updates['status'] = $request->boolean('processed') ? 'converted' : 'new';
        }

        if ($request->filled('property_type')) {
            $updates['property_type'] = $validated['property_type'];
        }
        if ($request->filled('seller_name')) {
            $updates['seller_name'] = trim($validated['seller_name']);
        }
        if ($request->filled('whatsapp_number')) {
            $norm = SellerVoiceSubmission::normalizeWhatsappNumber($validated['whatsapp_number']);
            if ($norm === null) {
                return response()->json([
                    'success' => false,
                    'field'   => 'whatsapp_number',
                    'message' => 'Invalid WhatsApp number format.',
                ], 422);
            }
            $updates['whatsapp_number'] = $norm;
        }
        if ($request->has('email')) {
            $updates['email'] = $validated['email'] ?: null;
        }
        if ($request->has('text_note')) {
            $updates['text_note'] = $validated['text_note'];
        }
        if ($request->has('ai_summary')) {
            $updates['ai_summary'] = $validated['ai_summary'];
        }
        if ($request->has('ai_extracted_data')) {
            $rawAi = $request->input('ai_extracted_data');
            if (is_string($rawAi)) {
                $rawAi = json_decode($rawAi, true);
            }
            $updates['ai_extracted_data'] = is_array($rawAi) ? $rawAi : null;
        }
        if ($request->has('converted_property_id')) {
            $updates['converted_property_id'] = $validated['converted_property_id'];
            if (!isset($updates['status']) && $validated['converted_property_id']) {
                $updates['status'] = 'converted';
            }
        }
        if ($request->has('admin_notes')) {
            $updates['admin_notes'] = $validated['admin_notes'];
        }

        if (!empty($updates)) {
            $submission->update($updates);
        }

        $submission->refresh()->load('convertedProperty');

        return response()->json([
            'success' => true,
            'message' => "সেলার রিকোয়েস্ট ({$submission->reference_code}) আপডেট করা হয়েছে।",
            'data'    => $this->formatSubmission($submission),
        ]);
    }

    /**
     * Bulk update status for multiple seller requests.
     */
    public function bulkStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids'         => 'nullable|array',
            'codes'       => 'nullable|array',
            'status'      => 'required|in:new,reviewing,converted,archived',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $ids = array_filter((array) ($validated['ids'] ?? []));
        $codes = array_filter((array) ($validated['codes'] ?? []));

        if (empty($ids) && empty($codes)) {
            return response()->json([
                'success' => false,
                'message' => 'Provide ids or codes array to update.',
            ], 422);
        }

        $query = SellerVoiceSubmission::query();
        $query->where(function ($q) use ($ids, $codes) {
            if (!empty($ids)) {
                $q->orWhereIn('id', $ids);
            }
            if (!empty($codes)) {
                $q->orWhereIn('reference_code', $codes);
            }
        });

        $updateData = ['status' => $validated['status']];
        if (array_key_exists('admin_notes', $validated) && $validated['admin_notes'] !== null) {
            $updateData['admin_notes'] = $validated['admin_notes'];
        }

        $updatedCount = $query->update($updateData);

        return response()->json([
            'success'       => true,
            'updated_count' => $updatedCount,
            'status'        => $validated['status'],
        ]);
    }

    /**
     * Delete a seller property request and clean up its local voice/media directory.
     */
    public function destroy(string|int $identifier): JsonResponse
    {
        $submission = $this->findByIdentifier($identifier);
        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Seller request not found.',
            ], 404);
        }

        $dir = "voice-submissions/{$submission->reference_code}";
        if (Storage::disk('local')->exists($dir)) {
            Storage::disk('local')->deleteDirectory($dir);
        }

        $code = $submission->reference_code;
        $id = $submission->id;
        $submission->delete();

        return response()->json([
            'success' => true,
            'message' => "সেলার রিকোয়েস্ট ({$code}) ডিলিট করা হয়েছে।",
            'deleted' => [
                'id'             => $id,
                'reference_code' => $code,
            ],
        ]);
    }

    /**
     * Stream or download voice audio / attachment files via API for automated processing.
     */
    public function streamFile(Request $request, string|int $identifier, string $type, string $index = 'primary'): StreamedResponse
    {
        $submission = $this->findByIdentifier($identifier);
        if (!$submission) {
            abort(404, 'Seller request not found.');
        }

        $path = null;
        $filename = null;

        if ($type === 'audio' && ($index === 'primary' || $index === '')) {
            $path = $submission->voice_audio_path;
            $filename = $path ? basename($path) : null;
        } else {
            $idx = is_numeric($index) ? (int) $index : -1;
            $media = is_array($submission->media_files) ? $submission->media_files : [];
            if (isset($media[$idx]['path'])) {
                $path = $media[$idx]['path'];
                $filename = $media[$idx]['name'] ?? basename($path);
            }
        }

        if (!$path || !Storage::disk('local')->exists($path)) {
            abort(404, 'File not found.');
        }

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($path, $filename);
        }

        return Storage::disk('local')->response($path);
    }

    protected function findByIdentifier(string|int $identifier): ?SellerVoiceSubmission
    {
        return SellerVoiceSubmission::with('convertedProperty')
            ->where('id', $identifier)
            ->orWhere('reference_code', $identifier)
            ->first();
    }

    protected function applyFilters($query, array $input): void
    {
        // Filter by processing state: unprocessed vs processed
        $procRaw = $input['processed'] ?? ($input['processing_state'] ?? null);
        if ($procRaw !== null && $procRaw !== '' && $procRaw !== 'all') {
            $procStr = strtolower((string) $procRaw);
            if (in_array($procStr, ['unprocessed', 'false', '0', 'pending'], true)) {
                $query->unprocessed();
            } elseif (in_array($procStr, ['processed', 'true', '1', 'done'], true)) {
                $query->processed();
            }
        }

        // Filter by explicit status(es)
        if (!empty($input['status']) && $input['status'] !== 'all') {
            $statuses = is_array($input['status'])
                ? $input['status']
                : array_filter(array_map('trim', explode(',', (string) $input['status'])));
            if (!empty($statuses)) {
                $query->whereIn('status', $statuses);
            }
        }

        // Filter by property type(s)
        $rawType = $input['property_type'] ?? ($input['type'] ?? null);
        if (!empty($rawType) && $rawType !== 'all') {
            $types = is_array($rawType)
                ? $rawType
                : array_filter(array_map('trim', explode(',', (string) $rawType)));
            if (!empty($types)) {
                $query->whereIn('property_type', $types);
            }
        }

        // Filter by finalized flag if explicitly specified
        if (array_key_exists('finalized', $input) && $input['finalized'] !== '' && $input['finalized'] !== null) {
            if (filter_var($input['finalized'], FILTER_VALIDATE_BOOLEAN)) {
                $query->whereNotNull('finalized_at');
            } else {
                $query->whereNull('finalized_at');
            }
        }

        // Filter by has_voice
        if (array_key_exists('has_voice', $input) && $input['has_voice'] !== '' && $input['has_voice'] !== null) {
            if (filter_var($input['has_voice'], FILTER_VALIDATE_BOOLEAN)) {
                $query->where(function ($q) {
                    $q->whereNotNull('voice_audio_path')
                      ->where('voice_audio_path', '!=', '')
                      ->orWhere('media_files', 'like', '%"kind":"audio"%');
                });
            }
        }

        // Bulk IDs filter
        if (!empty($input['ids'])) {
            $ids = is_array($input['ids'])
                ? $input['ids']
                : array_filter(array_map('trim', explode(',', (string) $input['ids'])));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        // Bulk reference codes filter
        $rawCodes = $input['codes'] ?? ($input['reference_codes'] ?? null);
        if (!empty($rawCodes)) {
            $codes = is_array($rawCodes)
                ? $rawCodes
                : array_filter(array_map('trim', explode(',', (string) $rawCodes)));
            if (!empty($codes)) {
                $query->whereIn('reference_code', $codes);
            }
        }

        // Search query
        $search = trim((string) ($input['q'] ?? ($input['search'] ?? '')));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_code', 'like', "%{$search}%")
                  ->orWhere('seller_name', 'like', "%{$search}%")
                  ->orWhere('whatsapp_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('text_note', 'like', "%{$search}%")
                  ->orWhere('ai_summary', 'like', "%{$search}%")
                  ->orWhere('admin_notes', 'like', "%{$search}%");
            });
        }
    }

    protected function getCounts(): array
    {
        return [
            'all'         => SellerVoiceSubmission::count(),
            'unprocessed' => SellerVoiceSubmission::unprocessed()->count(),
            'processed'   => SellerVoiceSubmission::processed()->count(),
            'new'         => SellerVoiceSubmission::where('status', 'new')->count(),
            'reviewing'   => SellerVoiceSubmission::where('status', 'reviewing')->count(),
            'converted'   => SellerVoiceSubmission::where('status', 'converted')->count(),
            'archived'    => SellerVoiceSubmission::where('status', 'archived')->count(),
        ];
    }

    protected function formatSubmission(SellerVoiceSubmission $sub): array
    {
        $mediaFiles = is_array($sub->media_files) ? $sub->media_files : [];
        $voiceClips = [];
        $attachments = [];
        $totalDuration = max(0, (int) $sub->voice_duration_sec);

        if (!empty($sub->voice_audio_path)) {
            $exists = Storage::disk('local')->exists($sub->voice_audio_path);
            $voiceClips[] = [
                'file_key'           => 'primary',
                'clip_number'        => 1,
                'name'               => basename($sub->voice_audio_path),
                'duration_sec'       => (int) $sub->voice_duration_sec,
                'formatted_duration' => $sub->formatted_duration,
                'size_bytes'         => $exists ? Storage::disk('local')->size($sub->voice_audio_path) : null,
                'mime_type'          => $exists ? Storage::disk('local')->mimeType($sub->voice_audio_path) : null,
                'download_url'       => route('api.v1.seller-requests.file', ['identifier' => $sub->id, 'type' => 'audio', 'index' => 'primary']),
                'local_path'         => $exists ? Storage::disk('local')->path($sub->voice_audio_path) : null,
            ];
        }

        foreach ($mediaFiles as $idx => $mf) {
            $path = $mf['path'] ?? null;
            if (!$path) {
                continue;
            }
            $exists = Storage::disk('local')->exists($path);
            $kind = $mf['kind'] ?? 'photo';

            if ($kind === 'audio') {
                $dur = max(0, (int) ($mf['duration'] ?? 0));
                $totalDuration += $dur;
                $voiceClips[] = [
                    'file_key'           => (string) $idx,
                    'clip_number'        => count($voiceClips) + 1,
                    'name'               => $mf['name'] ?? basename($path),
                    'duration_sec'       => $dur,
                    'formatted_duration' => sprintf('%02d:%02d', intdiv($dur, 60), $dur % 60),
                    'size_bytes'         => $mf['size'] ?? ($exists ? Storage::disk('local')->size($path) : null),
                    'mime_type'          => $exists ? Storage::disk('local')->mimeType($path) : null,
                    'download_url'       => route('api.v1.seller-requests.file', ['identifier' => $sub->id, 'type' => 'audio', 'index' => (string) $idx]),
                    'local_path'         => $exists ? Storage::disk('local')->path($path) : null,
                ];
            } else {
                $attachments[] = [
                    'file_key'     => (string) $idx,
                    'kind'         => $kind,
                    'name'         => $mf['name'] ?? basename($path),
                    'size_bytes'   => $mf['size'] ?? ($exists ? Storage::disk('local')->size($path) : null),
                    'mime_type'    => $exists ? Storage::disk('local')->mimeType($path) : null,
                    'download_url' => route('api.v1.seller-requests.file', ['identifier' => $sub->id, 'type' => 'media', 'index' => (string) $idx]),
                    'local_path'   => $exists ? Storage::disk('local')->path($path) : null,
                ];
            }
        }

        return [
            'id'                    => $sub->id,
            'reference_code'        => $sub->reference_code,
            'property_type'         => $sub->property_type,
            'property_type_label'   => $sub->property_type_label,
            'seller_name'           => $sub->seller_name,
            'whatsapp_number'       => $sub->whatsapp_number,
            'whatsapp_url'          => $sub->whatsapp_url,
            'email'                 => $sub->email,
            'status'                => $sub->status,
            'status_label'          => $sub->status_label,
            'is_processed'          => $sub->is_processed,
            'processing_state'      => $sub->is_processed ? 'processed' : 'unprocessed',
            'is_finalized'          => !is_null($sub->finalized_at),
            'text_note'             => $sub->text_note,
            'voice_duration_sec'    => (int) $sub->voice_duration_sec,
            'total_voice_clips'     => count($voiceClips),
            'total_duration_sec'    => $totalDuration,
            'formatted_total_duration' => sprintf('%02d:%02d', intdiv($totalDuration, 60), $totalDuration % 60),
            'voice_clips'           => $voiceClips,
            'attachments'           => $attachments,
            'ai_summary'            => $sub->ai_summary,
            'ai_extracted_data'     => $sub->ai_extracted_data,
            'converted_property_id' => $sub->converted_property_id,
            'converted_property'    => $sub->convertedProperty ? [
                'id'             => $sub->convertedProperty->id,
                'property_code'  => $sub->convertedProperty->property_code,
                'title'          => $sub->convertedProperty->title,
                'slug'           => $sub->convertedProperty->slug,
                'status'         => $sub->convertedProperty->status,
                'public_url'     => $sub->convertedProperty->status === 'live' ? route('property.show', $sub->convertedProperty->slug) : null,
                'admin_edit_url' => route('admin.properties.edit', $sub->convertedProperty->id),
            ] : null,
            'admin_notes'           => $sub->admin_notes,
            'admin_url'             => route('admin.voice-submissions.show', $sub->id),
            'locale'                => $sub->locale,
            'finalized_at'          => $sub->finalized_at?->toIso8601String(),
            'created_at'            => $sub->created_at?->toIso8601String(),
            'updated_at'            => $sub->updated_at?->toIso8601String(),
        ];
    }
}

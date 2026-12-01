<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerVoiceSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VoiceSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = SellerVoiceSubmission::with('convertedProperty')->latest();

        if ($status !== 'all' && in_array($status, ['new', 'reviewing', 'converted', 'archived'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference_code', 'like', "%{$search}%")
                  ->orWhere('seller_name', 'like', "%{$search}%")
                  ->orWhere('whatsapp_number', 'like', "%{$search}%")
                  ->orWhere('text_note', 'like', "%{$search}%");
            });
        }

        $submissions = $query->paginate(20)->withQueryString();
        $counts = $this->getStatusCounts();

        return view('admin.voice-submissions.index', compact('submissions', 'status', 'search', 'counts'));
    }

    public function show(SellerVoiceSubmission $submission): View
    {
        $status = 'all';
        $search = $submission->reference_code;
        $submissions = SellerVoiceSubmission::with('convertedProperty')
            ->where('id', $submission->id)
            ->paginate(1);
        $counts = $this->getStatusCounts();

        return view('admin.voice-submissions.index', [
            'submissions'       => $submissions,
            'status'            => $status,
            'search'            => $search,
            'counts'            => $counts,
            'focusedSubmission' => $submission,
        ]);
    }

    protected function getStatusCounts(): array
    {
        return [
            'all'       => SellerVoiceSubmission::count(),
            'new'       => SellerVoiceSubmission::where('status', 'new')->count(),
            'reviewing' => SellerVoiceSubmission::where('status', 'reviewing')->count(),
            'converted' => SellerVoiceSubmission::where('status', 'converted')->count(),
            'archived'  => SellerVoiceSubmission::where('status', 'archived')->count(),
        ];
    }

    public function streamFile(Request $request, SellerVoiceSubmission $submission): StreamedResponse
    {
        $type = $request->query('type', 'audio');
        $path = null;
        $filename = null;

        if ($type === 'audio' && $submission->voice_audio_path) {
            $path = $submission->voice_audio_path;
            $filename = basename($path);
        } elseif ($type === 'media') {
            $idx = (int) $request->query('index', -1);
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

    public function updateStatus(Request $request, SellerVoiceSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'status'      => 'required|in:new,reviewing,converted,archived',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $submission->update([
            'status'      => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $submission->admin_notes,
        ]);

        return back()->with('success', "ভয়েস রিকোয়েস্ট ({$submission->reference_code}) আপডেট করা হয়েছে।");
    }

    public function convertToProperty(SellerVoiceSubmission $submission): RedirectResponse
    {
        if ($submission->status === 'new') {
            $submission->update(['status' => 'reviewing']);
        }

        return redirect()->route('property.create', [
            'from_voice' => $submission->id,
            'role'       => 'owner',
        ]);
    }

    public function destroy(SellerVoiceSubmission $submission): RedirectResponse
    {
        $dir = "voice-submissions/{$submission->reference_code}";
        if (Storage::disk('local')->exists($dir)) {
            Storage::disk('local')->deleteDirectory($dir);
        }

        $code = $submission->reference_code;
        $submission->delete();

        return back()->with('success', "ভয়েস রিকোয়েস্ট ({$code}) ডিলিট করা হয়েছে।");
    }
}

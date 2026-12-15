<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\NewsletterList;
use App\Models\NewsletterSuppression;
use App\Services\Newsletter\EmailValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactListController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $lists = NewsletterList::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $suppressedEmails = NewsletterSuppression::query()->pluck('email')->all();

        $lists->getCollection()->transform(function (NewsletterList $list) use ($suppressedEmails) {
            $query = $list->contacts()->wherePivot('status', 'active');
            if (! empty($suppressedEmails)) {
                $query->whereNotIn('newsletter_contacts.email', $suppressedEmails);
            }
            $list->audience_count = $query->count();

            return $list;
        });

        $blogListIds = app(\App\Services\Newsletter\NewsletterSettings::class)->forView()['blog_lists'] ?? [];

        return view('admin.newsletter.lists.index', compact('lists', 'search', 'blogListIds'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subscription_message' => ['nullable', 'string', 'max:2000'],
        ]);

        $list = NewsletterList::create($validated);

        return redirect()
            ->route('admin.newsletter.lists.edit', $list)
            ->with('success', 'নতুন কন্টাক্ট লিস্ট তৈরি হয়েছে।');
    }

    public function edit(Request $request, NewsletterList $list): View
    {
        $search = trim((string) $request->query('q', ''));

        $contacts = $list->contacts()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('newsletter_contacts.email', 'like', "%{$search}%")
                        ->orWhere('newsletter_contacts.name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('newsletter_contact_list.id')
            ->paginate(50)
            ->withQueryString();

        $audienceCount = $list->activeAudienceCount();
        $totalCount = $list->contacts()->count();
        $invalidCount = $list->contacts()->where('newsletter_contacts.email_check', 'invalid')->count();
        $suppressedEmails = NewsletterSuppression::query()
            ->whereIn('email', $contacts->getCollection()->pluck('email')->all())
            ->pluck('reason', 'email')
            ->all();

        return view('admin.newsletter.lists.edit', compact(
            'list',
            'contacts',
            'search',
            'audienceCount',
            'totalCount',
            'invalidCount',
            'suppressedEmails'
        ));
    }

    public function update(Request $request, NewsletterList $list): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subscription_message' => ['nullable', 'string', 'max:2000'],
        ]);

        $list->update($validated);

        return redirect()
            ->route('admin.newsletter.lists.edit', $list)
            ->with('success', 'কন্টাক্ট লিস্ট আপডেট হয়েছে।');
    }

    public function destroy(NewsletterList $list): RedirectResponse
    {
        $list->delete();

        return redirect()
            ->route('admin.newsletter.lists.index')
            ->with('success', 'কন্টাক্ট লিস্ট মুছে ফেলা হয়েছে।');
    }

    public function validateEmails(Request $request, NewsletterList $list, EmailValidationService $validator): JsonResponse
    {
        $offset = max(0, (int) $request->input('offset', 0));
        $result = $validator->validateBatch($list, 100, $offset);

        return response()->json($result);
    }

    public function removeInvalid(NewsletterList $list, EmailValidationService $validator): RedirectResponse
    {
        $removed = $validator->removeInvalidFromList($list);

        return redirect()
            ->route('admin.newsletter.lists.edit', $list)
            ->with('success', "{$removed}টি অবৈধ ইমেইল এই লিস্ট থেকে সরানো হয়েছে।");
    }
}

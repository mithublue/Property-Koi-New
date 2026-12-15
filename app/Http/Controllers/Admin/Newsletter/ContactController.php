<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\NewsletterContact;
use App\Models\NewsletterList;
use App\Models\NewsletterSuppression;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request, NewsletterList $list): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        if (NewsletterSuppression::where('email', $email)->exists()) {
            return redirect()
                ->route('admin.newsletter.lists.edit', $list)
                ->withErrors(['email' => 'এই ইমেইলটি আনসাবস্ক্রাইব/বাউন্স তালিকায় আছে, তাই ম্যানুয়ালি যোগ করা যাবে না।']);
        }

        $contact = NewsletterContact::firstOrCreate(
            ['email' => $email],
            [
                'name' => $validated['name'] ?? null,
                'phone' => $validated['phone'] ?? null,
            ]
        );

        if (! $contact->wasRecentlyCreated) {
            $updates = [];
            if (empty($contact->name) && ! empty($validated['name'])) {
                $updates['name'] = $validated['name'];
            }
            if (empty($contact->phone) && ! empty($validated['phone'])) {
                $updates['phone'] = $validated['phone'];
            }
            if (! empty($updates)) {
                $contact->update($updates);
            }
        }

        $list->contacts()->syncWithoutDetaching([
            $contact->id => [
                'status' => 'active',
                'source' => 'manual',
                'confirmed_at' => now(),
            ],
        ]);

        return redirect()
            ->route('admin.newsletter.lists.edit', $list)
            ->with('success', 'সাবস্ক্রাইবার লিস্টে যোগ করা হয়েছে।');
    }

    public function removeFromList(NewsletterList $list, NewsletterContact $contact): RedirectResponse
    {
        $list->contacts()->detach($contact->id);

        return redirect()
            ->route('admin.newsletter.lists.edit', $list)
            ->with('success', 'সাবস্ক্রাইবারকে এই লিস্ট থেকে সরানো হয়েছে।');
    }

    public function bulkDestroy(Request $request, NewsletterList $list): RedirectResponse
    {
        $validated = $request->validate([
            'contact_ids' => ['required', 'array', 'min:1'],
            'contact_ids.*' => ['integer'],
            'scope' => ['required', 'in:list,all'],
        ]);

        $ids = array_map('intval', $validated['contact_ids']);

        if ($validated['scope'] === 'all') {
            NewsletterContact::whereIn('id', $ids)->delete();
            $msg = 'নির্বাচিত সাবস্ক্রাইবারদের সব লিস্ট থেকে মুছে ফেলা হয়েছে।';
        } else {
            $list->contacts()->detach($ids);
            $msg = 'নির্বাচিত সাবস্ক্রাইবারদের এই লিস্ট থেকে সরানো হয়েছে।';
        }

        return redirect()
            ->route('admin.newsletter.lists.edit', $list)
            ->with('success', $msg);
    }
}

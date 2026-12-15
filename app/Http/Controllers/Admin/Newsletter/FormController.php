<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\NewsletterForm;
use App\Models\NewsletterList;
use App\Services\Newsletter\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $forms = NewsletterForm::with('list')
            ->when(in_array($status, ['published', 'draft'], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.newsletter.forms.index', compact('forms', 'status', 'search'));
    }

    public function create(): View
    {
        $lists = NewsletterList::orderBy('name')->get();
        $availableFields = SubscriptionService::AVAILABLE_FIELDS;
        $form = new NewsletterForm([
            'type' => 'standalone',
            'status' => 'published',
            'double_opt_in' => true,
            'button_text' => 'সাবস্ক্রাইব করুন',
            'fields' => [
                ['key' => 'email', 'label' => 'ইমেইল', 'placeholder' => 'your@email.com', 'required' => true],
                ['key' => 'name', 'label' => 'আপনার নাম', 'placeholder' => 'নাম লিখুন', 'required' => false],
            ],
        ]);

        return view('admin.newsletter.forms.edit', compact('form', 'lists', 'availableFields'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateForm($request);
        $form = NewsletterForm::create($data);

        return redirect()
            ->route('admin.newsletter.forms.edit', $form)
            ->with('success', 'নতুন নিউজলেটার ফর্ম তৈরি হয়েছে।');
    }

    public function edit(NewsletterForm $form): View
    {
        $lists = NewsletterList::orderBy('name')->get();
        $availableFields = SubscriptionService::AVAILABLE_FIELDS;

        return view('admin.newsletter.forms.edit', compact('form', 'lists', 'availableFields'));
    }

    public function update(Request $request, NewsletterForm $form): RedirectResponse
    {
        $data = $this->validateForm($request);
        $form->update($data);

        return redirect()
            ->route('admin.newsletter.forms.edit', $form)
            ->with('success', 'ফর্ম আপডেট হয়েছে।');
    }

    public function destroy(NewsletterForm $form): RedirectResponse
    {
        $form->delete();

        return redirect()
            ->route('admin.newsletter.forms.index')
            ->with('success', 'ফর্ম মুছে ফেলা হয়েছে।');
    }

    protected function validateForm(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:standalone,inline'],
            'status' => ['required', 'in:published,draft'],
            'list_id' => ['nullable', 'exists:newsletter_lists,id'],
            'fields_json' => ['required', 'string'],
            'double_opt_in' => ['nullable'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'success_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $fields = json_decode($validated['fields_json'], true);
        if (! is_array($fields)) {
            $fields = [];
        }

        // Ensure email is always present and required
        $hasEmail = false;
        $sanitized = [];
        foreach ($fields as $f) {
            $key = (string) ($f['key'] ?? '');
            if (! array_key_exists($key, SubscriptionService::AVAILABLE_FIELDS)) {
                continue;
            }
            $isEmail = $key === 'email';
            if ($isEmail) {
                $hasEmail = true;
            }
            $sanitized[] = [
                'key' => $key,
                'label' => trim((string) ($f['label'] ?? SubscriptionService::AVAILABLE_FIELDS[$key])),
                'placeholder' => trim((string) ($f['placeholder'] ?? '')),
                'required' => $isEmail ? true : ! empty($f['required']),
            ];
        }

        if (! $hasEmail) {
            array_unshift($sanitized, [
                'key' => 'email',
                'label' => 'ইমেইল',
                'placeholder' => 'your@email.com',
                'required' => true,
            ]);
        }

        return [
            'name' => $validated['name'],
            'type' => $validated['type'],
            'status' => $validated['status'],
            'list_id' => $validated['list_id'] ?? null,
            'fields' => $sanitized,
            'double_opt_in' => ! empty($validated['double_opt_in']),
            'button_text' => $validated['button_text'] ?: 'সাবস্ক্রাইব করুন',
            'success_message' => $validated['success_message'] ?? null,
        ];
    }
}

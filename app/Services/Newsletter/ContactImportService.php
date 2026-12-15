<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterContact;
use App\Models\NewsletterList;
use App\Models\NewsletterSuppression;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ContactImportService
{
    public const ALLOWED_FIELDS = [
        'email',
        'name',
        'lastname',
        'middlename',
        'phone',
        'date_of_birth',
        'company_name',
        'industry',
        'department',
        'job_title',
        'state',
        'postal_code',
        'lead_source',
        'salary',
        'country',
        'city',
        'tags',
    ];

    public function importBatch(NewsletterList $list, array $rows, bool $consentConfirmed = true): array
    {
        if (! $consentConfirmed) {
            throw new InvalidArgumentException('ইমপোর্ট করার আগে কন্টাক্টদের ইমেইল পাওয়ার সম্মতি নিশ্চিত করতে হবে।');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $suppressed = 0;
        $errors = [];

        $suppressedSet = NewsletterSuppression::query()
            ->pluck('email')
            ->map(fn ($e) => mb_strtolower(trim((string) $e)))
            ->flip()
            ->all();

        $now = now();

        DB::transaction(function () use (
            $list,
            $rows,
            $suppressedSet,
            $now,
            &$created,
            &$updated,
            &$skipped,
            &$suppressed,
            &$errors
        ): void {
            foreach ($rows as $index => $row) {
                if (! is_array($row)) {
                    $errors[] = 'সারি '.($index + 1).': অকার্যকর ডেটা।';

                    continue;
                }

                $email = mb_strtolower(trim((string) ($row['email'] ?? '')));
                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'সারি '.($index + 1).': অবৈধ ইমেইল ('.($row['email'] ?? '').')।';

                    continue;
                }

                if (isset($suppressedSet[$email])) {
                    $suppressed++;
                    $skipped++;

                    continue;
                }

                $attributes = [];
                foreach (self::ALLOWED_FIELDS as $field) {
                    if ($field === 'email') {
                        continue;
                    }
                    if (array_key_exists($field, $row) && $row[$field] !== null && trim((string) $row[$field]) !== '') {
                        $attributes[$field] = trim((string) $row[$field]);
                    }
                }

                $existing = NewsletterContact::where('email', $email)->first();

                if (! $existing) {
                    $contact = NewsletterContact::create(array_merge(['email' => $email], $attributes));
                    $list->contacts()->syncWithoutDetaching([
                        $contact->id => [
                            'status' => 'active',
                            'source' => 'import',
                            'confirmed_at' => $now,
                        ],
                    ]);
                    $created++;

                    continue;
                }

                $updates = [];
                foreach ($attributes as $k => $v) {
                    if (empty($existing->{$k})) {
                        $updates[$k] = $v;
                    }
                }
                if (! empty($updates)) {
                    $existing->update($updates);
                }

                $pivotExists = $list->contacts()->where('newsletter_contacts.id', $existing->id)->exists();
                if ($pivotExists) {
                    $skipped++;
                } else {
                    $list->contacts()->attach($existing->id, [
                        'status' => 'active',
                        'source' => 'import',
                        'confirmed_at' => $now,
                    ]);
                    $updated++;
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'suppressed' => $suppressed,
            'errors' => array_slice($errors, 0, 50),
        ];
    }
}

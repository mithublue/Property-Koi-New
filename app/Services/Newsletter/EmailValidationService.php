<?php

namespace App\Services\Newsletter;

use App\Models\NewsletterList;

class EmailValidationService
{
    public const DISPOSABLE_DOMAINS = [
        'mailinator.com',
        'guerrillamail.com',
        'tempmail.com',
        '10minutemail.com',
        'yopmail.com',
        'throwawaymail.com',
        'trashmail.com',
        'fakeinbox.com',
        'getnada.com',
        'dispostable.com',
    ];

    /**
     * Validate a batch of contacts in a list (syntax, disposable domain, MX/A DNS).
     *
     * @param  callable|null  $dnsChecker  fn(string $domain): ?bool (true=valid, false=invalid, null=unknown)
     */
    public function validateBatch(NewsletterList $list, int $limit = 100, int $offset = 0, ?callable $dnsChecker = null): array
    {
        $total = $list->contacts()->count();
        $contacts = $list->contacts()
            ->orderBy('newsletter_contacts.id')
            ->skip($offset)
            ->take($limit)
            ->get();

        $counts = ['valid' => 0, 'invalid' => 0, 'unknown' => 0];
        $dnsCache = [];

        foreach ($contacts as $contact) {
            $result = $this->checkEmail($contact->email, $dnsChecker, $dnsCache);
            if ($contact->email_check !== $result) {
                $contact->update(['email_check' => $result]);
            }
            $counts[$result]++;
        }

        $processed = $offset + $contacts->count();

        return [
            'total' => $total,
            'processed' => $processed,
            'done' => $processed >= $total || $contacts->isEmpty(),
            'counts' => $counts,
        ];
    }

    public function checkEmail(string $email, ?callable $dnsChecker = null, array &$dnsCache = []): string
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'invalid';
        }

        $parts = explode('@', $email);
        $domain = $parts[1] ?? '';
        if ($domain === '' || in_array($domain, self::DISPOSABLE_DOMAINS, true)) {
            return 'invalid';
        }

        if (array_key_exists($domain, $dnsCache)) {
            return $dnsCache[$domain];
        }

        $dnsResult = $dnsChecker ? $dnsChecker($domain) : $this->defaultDnsCheck($domain);
        $status = match ($dnsResult) {
            true => 'valid',
            false => 'invalid',
            default => 'unknown',
        };

        $dnsCache[$domain] = $status;

        return $status;
    }

    protected function defaultDnsCheck(string $domain): ?bool
    {
        try {
            if (! function_exists('checkdnsrr')) {
                return null;
            }
            if (@checkdnsrr($domain, 'MX') || @checkdnsrr($domain, 'A')) {
                return true;
            }

            return false;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function removeInvalidFromList(NewsletterList $list): int
    {
        $invalidIds = $list->contacts()
            ->where('newsletter_contacts.email_check', 'invalid')
            ->pluck('newsletter_contacts.id')
            ->all();

        if (empty($invalidIds)) {
            return 0;
        }

        $list->contacts()->detach($invalidIds);

        return count($invalidIds);
    }
}

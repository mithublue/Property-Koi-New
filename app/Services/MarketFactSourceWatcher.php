<?php

namespace App\Services;

use App\Models\MarketFact;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Daily check of each market fact's official source page.
 * It only compares text; it never changes a number. When the relevant text changes,
 * the fact is flagged (needs_review) and the admin gets a Telegram alert.
 */
class MarketFactSourceWatcher
{
    /**
     * @return array{checked: int, changed: array<int, string>, failed: array<int, string>, baselined: int}
     */
    public static function run(): array
    {
        $result = ['checked' => 0, 'changed' => [], 'failed' => [], 'baselined' => 0];
        $pages = [];

        foreach (MarketFact::whereNotNull('source_url')->where('source_url', '!=', '')->get() as $fact) {
            $url = $fact->source_url;
            if (! array_key_exists($url, $pages)) {
                $pages[$url] = self::fetchText($url);
            }
            $text = $pages[$url];
            if ($text === null) {
                $result['failed'][] = $fact->country . ' ' . $fact->key;
                continue;
            }

            $hash = hash('sha256', self::relevantText($text, (string) $fact->watch_keywords));
            $result['checked']++;

            if ($fact->source_hash === null) {
                $result['baselined']++;
            } elseif (! hash_equals($fact->source_hash, $hash)) {
                $fact->needs_review = true;
                $result['changed'][] = $fact->country . ' ' . $fact->key;
            }

            $fact->source_hash = $hash;
            $fact->source_checked_at = now();
            $fact->save();
        }

        if ($result['changed'] !== []) {
            self::alert($result['changed']);
        }

        return $result;
    }

    /** Admin confirmed the value after a change: clear the flag and start comparing from the current page. */
    public static function markReviewed(MarketFact $fact): void
    {
        $fact->needs_review = false;
        $fact->verified_at = now()->toDateString();
        $fact->save();
    }

    public static function fetchText(string $url): ?string
    {
        try {
            $response = Http::timeout(25)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; PropertyKoiFactCheck/1.0)'])->get($url);
            if (! $response->successful()) {
                return null;
            }
            $body = (string) $response->body();
            $type = strtolower((string) $response->header('Content-Type'));
            if (str_contains($type, 'pdf')) {
                // PDF: compare the raw bytes (any new version of the file counts as a change).
                return $body;
            }

            return self::htmlToText($body);
        } catch (Throwable $e) {
            Log::warning('Fact source fetch failed', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }
    }

    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style|noscript|svg)[^>]*>.*?</\1>#si', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags(preg_replace('#<(br|p|div|li|tr|h[1-6])[^>]*>#i', "\n", $html) ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? $text);
    }

    /**
     * Only sentences that mention one of the keywords are compared, so ads or menus changing do not raise alarms.
     */
    public static function relevantText(string $text, string $keywords): string
    {
        $words = array_values(array_filter(array_map('trim', explode(',', $keywords))));
        if ($words === []) {
            return $text;
        }
        $sentences = preg_split('/(?<=[.!?])\s+|\n+/u', $text) ?: [];
        $hits = array_filter($sentences, function (string $sentence) use ($words): bool {
            foreach ($words as $word) {
                if (mb_stripos($sentence, $word) !== false) {
                    return true;
                }
            }

            return false;
        });

        return implode("\n", array_map('trim', $hits));
    }

    /**
     * @param  array<int, string>  $changed
     */
    protected static function alert(array $changed): void
    {
        $message = "⚠️ <b>Market fact source changed</b>\n"
            . "The official page behind these numbers changed. Please re-check them in Admin → মার্কেট, রেট ও আইনি তথ্য:\n• "
            . implode("\n• ", $changed);
        try {
            TelegramService::sendAdminAlert($message);
        } catch (Throwable $e) {
            Log::warning('Fact source alert failed', ['error' => $e->getMessage()]);
        }
    }
}

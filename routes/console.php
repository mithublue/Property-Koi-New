<?php

use App\Models\Setting;
use App\Services\BuyerDemandMatchService;
use App\Services\ExchangeRateSyncService;
use App\Services\MarketFactSourceWatcher;
use App\Services\Newsletter\NewsletterDispatcher;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demand:match {--force}', function () {
    $force = (bool) $this->option('force');
    $res = BuyerDemandMatchService::runDailyDemandMatching($force);
    $this->info('Demand matching completed: '.json_encode($res));
})->purpose('Run daily buyer demand matching and send alerts');

Artisan::command('fx:sync', function () {
    $result = ExchangeRateSyncService::sync();
    $result['success']
        ? $this->info('FX rates updated: '.json_encode($result['rates']))
        : $this->error('FX sync failed: '.($result['error'] ?? 'unknown'));
})->purpose('Update USD/TRY/MYR to BDT rates for the international "≈ ৳" helpers');

Artisan::command('facts:check-sources', function () {
    $result = MarketFactSourceWatcher::run();
    $this->info('Fact sources checked: '.json_encode($result));
})->purpose('Check official source pages of market facts; flag facts whose source text changed');

Artisan::command('newsletter:tick', function () {
    $res = app(NewsletterDispatcher::class)->tick();
    $this->info('Newsletter tick: '.json_encode($res));
})->purpose('Process newsletter queue, scheduled campaigns, and guide auto-dispatch sweep');

Artisan::command('newsletter:daily-guide {--force}', function () {
    $force = (bool) $this->option('force');
    $res = app(\App\Services\Newsletter\GuideNewsletterService::class)->runDailyLatestGuide($force);
    if (!empty($res['dispatched'])) {
        app(NewsletterDispatcher::class)->tick(false);
    }
    $this->info('Daily guide automation: '.json_encode($res, JSON_UNESCAPED_UNICODE));
})->purpose('Run daily property guide newsletter automation for today\'s latest guide');

Artisan::command('newsletter:dispatch-guide {guide} {--summary-html=} {--cta-html=} {--subject=} {--force}', function () {
    $arg = (string) $this->argument('guide');
    $guide = is_numeric($arg) ? \App\Models\Guide::find((int) $arg) : \App\Models\Guide::where('slug', $arg)->first();
    if (!$guide) {
        $this->error('Guide not found.');
        return;
    }
    $res = app(\App\Services\Newsletter\GuideNewsletterService::class)->dispatchGuideWithCustomCta(
        $guide,
        $this->option('cta-html') ?: null,
        $this->option('subject') ?: null,
        (bool) $this->option('force'),
        $this->option('summary-html') ?: null
    );
    if (!empty($res['dispatched'])) {
        app(NewsletterDispatcher::class)->tick(false);
    }
    $this->info(json_encode($res, JSON_UNESCAPED_UNICODE));
})->purpose('Dispatch a specific guide as a newsletter with optional AI custom CTA HTML');

Artisan::command('telegram:admin-alert {message} {--file=}', function () {
    $msg = (string) $this->argument('message');
    $results = [];
    if (trim($msg) !== '') {
        $results[] = \App\Services\TelegramService::sendAdminAlert($msg);
    }

    $file = $this->option('file');
    if (!empty($file) && is_file($file)) {
        $raw = trim((string) file_get_contents($file));
        $escaped = htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $maxLen = 3600;
        $chunks = [];
        $current = '';

        foreach (preg_split('/\R/', $escaped) as $line) {
            if (mb_strlen($current) + mb_strlen($line) + 1 > $maxLen) {
                if ($current !== '') {
                    $chunks[] = $current;
                    $current = '';
                }
                while (mb_strlen($line) > $maxLen) {
                    $chunks[] = mb_substr($line, 0, $maxLen);
                    $line = mb_substr($line, $maxLen);
                }
            }
            $current = $current === '' ? $line : ($current . "\n" . $line);
        }
        if ($current !== '') {
            $chunks[] = $current;
        }

        $total = count($chunks);
        foreach ($chunks as $idx => $chunk) {
            $prefix = $total > 1 ? "🎬 <b>স্ক্রিপ্ট (" . ($idx + 1) . "/{$total})</b>\n\n" : "🎬 <b>ফেসলেস ভিডিও স্ক্রিপ্ট</b>\n\n";
            $results[] = \App\Services\TelegramService::sendAdminAlert($prefix . $chunk);
        }
    }

    $this->info(json_encode($results, JSON_UNESCAPED_UNICODE));
})->purpose('Send a status alert (and optional full script file in chunks) to the PropertyKoi admin Telegram chat');

// PropertyKoi background schedulers
Schedule::command('newsletter:tick')->everyMinute();
Schedule::command('newsletter:daily-guide')->everyMinute();
Schedule::command('facts:check-sources')->dailyAt('06:30');
Schedule::command('demand:match')->dailyAt('09:00');
Schedule::command('fx:sync')->dailyAt('06:00')->when(fn () => ExchangeRateSyncService::isEnabled());
Schedule::command('sheets:sync')
    ->hourly()
    ->when(fn () => in_array(Setting::get('adm_sheet_auto_sync', '1'), ['1', 'yes', 'true'], true));

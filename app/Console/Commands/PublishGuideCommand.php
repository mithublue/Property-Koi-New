<?php

namespace App\Console\Commands;

use App\Models\Guide;
use App\Services\GuideImageService;
use App\Services\GuidePublisherService;
use App\Services\SeoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PublishGuideCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'guide:publish 
                            {--file= : Path to JSON guide file}
                            {--force : Force publishing even if topic similarity is detected}
                            {--sync-live : Automatically sync the published guide to the live site}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish a new property guide/article with high SEO & AEO optimization from a JSON file';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->option('file');

        if (empty($filePath)) {
            $this->error('Please specify a guide JSON file via --file=<path>.');
            $this->info('Example: php artisan guide:publish --file=content/guides/my-new-guide.json');

            return 1;
        }

        $fullPath = File::exists($filePath) ? $filePath : base_path($filePath);

        if (! File::exists($fullPath)) {
            $this->error("File not found at: {$fullPath}");

            return 1;
        }

        $rawJson = File::get($fullPath);
        $data = json_decode($rawJson, true);

        if (! is_array($data) || empty($data['title']) || empty($data['content'])) {
            $this->error('Invalid guide JSON. "title" and "content" are required fields.');

            return 1;
        }

        $title = trim($data['title']);
        $slug = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($title);

        // Safeguard: Reject video script / camera stage directions from leaking into live blogs
        $scriptCues = [
            'ক্যামেরা অন',
            'ক্যামেরা ক্লোজ-আপ',
            'হোস্ট প্রম্পট',
            'ভিডিও ও স্ক্রিপ্ট',
            'ভিডিও ও ভ্লগ স্ক্রিপ্ট',
            'ভিডিও স্ক্রিপ্ট শুরু',
            'ক্যামেরা আউটরো',
            'ভিডিও শেষ করার স্পিচ',
        ];
        foreach ($scriptCues as $cue) {
            if (str_contains($data['content'], $cue)) {
                $this->error("Draft content contains video shooting/camera direction ('{$cue}'). Guides must be formatted as pristine, engaging blog articles without stage directions.");

                return 1;
            }
        }

        // Check topic uniqueness
        if (! $this->option('force')) {
            $existing = Guide::select(['id', 'title', 'slug'])->get();
            foreach ($existing as $g) {
                if ($g->slug === $slug) {
                    $this->error("Slug '{$slug}' already exists in guide ID #{$g->id} ('{$g->title}'). Use --force to override.");

                    return 1;
                }

                similar_text(mb_strtolower($title), mb_strtolower($g->title), $percent);
                if ($percent >= 85.0) {
                    $this->warn("High similarity ({$percent}%) with existing guide ID #{$g->id} ('{$g->title}'). Use --force to proceed.");

                    return 1;
                }
            }
        }

        // Reading time
        $readingTime = (int) ($data['reading_time_min'] ?? 0);
        if ($readingTime <= 0) {
            $wordCount = str_word_count(strip_tags($data['content']));
            $readingTime = max(2, (int) ceil($wordCount / 160));
        }

        // Resolve suitable royalty-free thumbnail if not provided or generic asset
        $coverImage = $data['cover_image'] ?? null;
        if (empty($coverImage) || str_contains($coverImage, 'assets/images/og-')) {
            $matched = GuideImageService::resolveForTopic(
                $title,
                $data['category'] ?? null,
                $data['seo_keywords'] ?? null,
                $data['excerpt'] ?? ($data['content'] ?? null)
            );
            if ($matched) {
                $coverImage = $matched;
            }
        }

        $guide = Guide::updateOrCreate(
            ['slug' => $slug],
            [
                'title' => $title,
                'category' => $data['category'] ?? 'buying_guides',
                'market' => isset($data['market']) ? strtoupper((string) $data['market']) : null,
                'excerpt' => $data['excerpt'] ?? null,
                'content' => $data['content'],
                'reading_time_min' => $readingTime,
                'author_name' => $data['author_name'] ?? 'Property Koi Desk',
                'cover_image' => $coverImage,
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'seo_keywords' => $data['seo_keywords'] ?? null,
                'faqs' => $data['faqs'] ?? [],
                'en_profile' => $data['en_profile'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'is_published' => (bool) ($data['is_published'] ?? true),
            ]
        );

        // Notify IndexNow
        try {
            SeoService::submitToIndexNow();
        } catch (\Throwable $e) {
        }

        if ($this->option('sync-live')) {
            $this->info('🌐 Syncing guide to live site...');
            try {
                $syncReport = GuidePublisherService::publishSingle($guide);
                if (! empty($syncReport['success'])) {
                    $this->info('🚀 Synced to live site: '.($syncReport['target_url'] ?? 'https://propertykoi.com'));
                } else {
                    $this->warn('⚠️ Live sync notice: '.($syncReport['message'] ?? 'Not synced'));
                }
            } catch (\Throwable $e) {
                $this->warn('⚠️ Live sync error: '.$e->getMessage());
            }
        }

        $this->info("✅ Successfully published guide: '{$guide->title}'");
        $this->info('🔗 Public URL: '.route('guides.show', $guide->slug));
        $this->info("📑 Category: {$guide->category_label}");
        $this->info("⏱️ Reading Time: {$guide->reading_time_min} mins");
        $faqsCount = is_array($guide->faqs) ? count($guide->faqs) : 0;
        $hasEnProfile = ! empty($guide->en_profile) && is_array($guide->en_profile);
        $this->info("🎯 Aggressive AEO Status: FAQs: {$faqsCount} items | Dual-Language English Profile: ".($hasEnProfile ? '✅ Active' : '⚠️ Missing'));

        return 0;
    }
}

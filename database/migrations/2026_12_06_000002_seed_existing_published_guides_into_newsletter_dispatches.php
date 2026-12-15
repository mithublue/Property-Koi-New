<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('guides') || ! Schema::hasTable('newsletter_guide_dispatches')) {
            return;
        }

        $now = now();
        $guides = DB::table('guides')
            ->where('is_published', true)
            ->select('id', 'slug')
            ->get();

        foreach ($guides as $guide) {
            DB::table('newsletter_guide_dispatches')->insertOrIgnore([
                'guide_id' => $guide->id,
                'slug' => $guide->slug,
                'campaign_id' => null,
                'result' => 'skipped',
                'reason' => 'pre_existing_before_newsletter',
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('newsletter_guide_dispatches')) {
            DB::table('newsletter_guide_dispatches')
                ->where('reason', 'pre_existing_before_newsletter')
                ->delete();
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1) Source watch columns: a daily job (facts:check-sources) fetches each fact's source page and flags
 *    the fact for review when the relevant text changes. It never writes numbers by itself.
 * 2) Seeds facts verified on 2026-12-02 from public sources. Existing rows (admin edits) are never overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('market_facts', function (Blueprint $table) {
            $table->string('watch_keywords')->nullable()->after('notes'); // comma list; only matching sentences are compared
            $table->string('source_hash', 64)->nullable()->after('watch_keywords');
            $table->timestamp('source_checked_at')->nullable()->after('source_hash');
            $table->boolean('needs_review')->default(false)->after('source_checked_at');
        });

        // Tests start from an empty fact table (calculators must not invent numbers).
        if (app()->runningUnitTests()) {
            return;
        }

        $verified = '2026-12-02';
        $facts = [
            ['TR', 'tapu_fee_percent', 'টাপু (দলিল) ফি', 'Title deed (Tapu) fee', '4', 'percent', null,
                'Harçlar Kanunu (Fees Code, Law 492) — mevzuat.gov.tr', 'https://www.mevzuat.gov.tr/mevzuatmetin/1.3.492.pdf',
                'Total 4% of the price (2% buyer + 2% seller by law), confirmed by the GİB FAQ (gib.gov.tr). In practice the buyer often pays both halves; the calculator shows the full 4%. Auto-check watches the official law text.',
                ''],
            ['TR', 'citizenship_min_investment_usd', 'নাগরিকত্বের ন্যূনতম বিনিয়োগ', 'Citizenship minimum investment', '400000', 'money', 'USD',
                'Invest in Türkiye — Acquiring property and citizenship', 'https://invest.gov.tr/en/InvestmentGuide/Pages/acquiring-property-and-citizenship.aspx',
                'Plus: title deed annotation not to sell for 3 years, official valuation and bank proof of payment.',
                'citizenship,400,000,USD'],
            ['MY', 'stamp_duty_percent', 'স্ট্যাম্প ডিউটি (বিদেশি, আবাসিক)', 'Stamp duty (foreigner, residential)', '8', 'percent', null,
                'LHDN (Inland Revenue Board) — Duti Setem', 'https://www.hasil.gov.my/duti-setem/',
                'Finance Act 2025 / Budget 2026: flat 8% on the full value for residential property bought by foreigners from 1 Jan 2026 (was 4%). Permanent residents and non-residential property differ. Auto-check watches the LHDN stamp duty page.',
                'duti setem,kadar,warganegara'],
            ['MY', 'foreign_min_price_myr_kuala_lumpur', 'কুয়ালালামপুরে বিদেশি ক্রেতার ন্যূনতম দাম', 'Foreign buyer minimum price — Kuala Lumpur', '1000000', 'money', 'MYR',
                'iProperty — Foreigners buying property in Malaysia', 'https://www.iproperty.com.my/guides/foreigners-buying-property-malaysia-complete-guide/',
                'Kuala Lumpur and Putrajaya: RM1 million. State consent is still needed; meeting the minimum does not guarantee approval. This site blocks automatic checks, so re-check by hand every 3 months.',
                'Kuala Lumpur,RM1 million,RM1,000,000'],
        ];

        foreach ($facts as [$country, $key, $bn, $en, $value, $type, $currency, $sourceName, $sourceUrl, $notes, $keywords]) {
            $exists = DB::table('market_facts')->where('country', $country)->where('key', $key)->exists();
            if ($exists) {
                DB::table('market_facts')->where('country', $country)->where('key', $key)->whereNull('watch_keywords')
                    ->update(['watch_keywords' => $keywords]);
                continue;
            }
            DB::table('market_facts')->insert([
                'country' => $country, 'key' => $key, 'label_bn' => $bn, 'label_en' => $en, 'value' => $value,
                'value_type' => $type, 'currency' => $currency, 'source_name' => $sourceName, 'source_url' => $sourceUrl,
                'verified_at' => $verified, 'notes' => $notes, 'watch_keywords' => $keywords,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('market_facts', function (Blueprint $table) {
            $table->dropColumn(['watch_keywords', 'source_hash', 'source_checked_at', 'needs_review']);
        });
    }
};

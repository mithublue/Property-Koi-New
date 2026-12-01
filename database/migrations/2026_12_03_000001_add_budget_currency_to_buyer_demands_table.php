<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * International Chahida (roadmap Phase 2): budgets of TR / MY demands are in USD / MYR, not BDT.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_demands', function (Blueprint $table) {
            $table->char('budget_currency', 3)->default('BDT')->after('max_budget');
        });
    }

    public function down(): void
    {
        Schema::table('buyer_demands', function (Blueprint $table) {
            $table->dropColumn('budget_currency');
        });
    }
};

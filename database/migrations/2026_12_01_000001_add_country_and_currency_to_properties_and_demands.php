<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * International expansion Phase 0: every property and buyer demand belongs to a country.
 * Existing rows become Bangladesh (BD / BDT) automatically through the defaults.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->char('country', 2)->default('BD')->after('type')->index();
            $table->char('currency', 3)->default('BDT')->after('country');
        });

        Schema::table('buyer_demands', function (Blueprint $table) {
            $table->char('country', 2)->default('BD')->after('property_type')->index();
        });
    }

    public function down(): void
    {
        Schema::table('buyer_demands', function (Blueprint $table) {
            $table->dropIndex(['country']);
            $table->dropColumn('country');
        });

        Schema::table('properties', function (Blueprint $table) {
            $table->dropIndex(['country']);
            $table->dropColumn(['country', 'currency']);
        });
    }
};

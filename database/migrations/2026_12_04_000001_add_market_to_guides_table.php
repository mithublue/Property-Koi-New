<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roadmap Phase 4: guides can belong to an international market (TR / MY) so /turkey/guides can list them.
 * Null = Bangladesh / general guide (all existing guides).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guides', function (Blueprint $table) {
            $table->char('market', 2)->nullable()->after('category')->index();
        });
    }

    public function down(): void
    {
        Schema::table('guides', function (Blueprint $table) {
            $table->dropIndex(['market']);
            $table->dropColumn('market');
        });
    }
};

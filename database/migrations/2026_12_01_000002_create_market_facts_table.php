<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of truth for legal / market numbers per country
 * (citizenship threshold, stamp duty, title-deed fee, foreign-buyer minimum price, ...).
 * Calculators, FAQs, guides and JSON-LD read from here. Never hard-code these numbers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_facts', function (Blueprint $table) {
            $table->id();
            $table->char('country', 2)->index();
            $table->string('key', 100);
            $table->string('label_bn')->nullable();
            $table->string('label_en')->nullable();
            $table->string('value');
            $table->string('value_type', 20)->default('number'); // number | percent | money | text
            $table->char('currency', 3)->nullable();
            $table->string('source_name')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->date('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['country', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('market_facts');
    }
};

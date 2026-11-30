<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyer_demands', function (Blueprint $table) {
            $table->string('voice_audio_path')->nullable()->after('notes');
            $table->unsignedInteger('voice_duration_sec')->nullable()->after('voice_audio_path');
        });
    }

    public function down(): void
    {
        Schema::table('buyer_demands', function (Blueprint $table) {
            $table->dropColumn(['voice_audio_path', 'voice_duration_sec']);
        });
    }
};

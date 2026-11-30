<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_voice_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->string('upload_token', 64);
            $table->string('property_type', 40)->default('other');
            $table->string('seller_name', 150);
            $table->string('whatsapp_number', 30);
            $table->string('email', 150)->nullable();
            $table->string('voice_audio_path', 500)->nullable();
            $table->unsignedInteger('voice_duration_sec')->default(0);
            $table->text('text_note')->nullable();
            $table->json('media_files')->nullable();
            $table->text('ai_summary')->nullable();
            $table->json('ai_extracted_data')->nullable();
            $table->string('status', 30)->default('new')->index();
            $table->foreignId('converted_property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->text('admin_notes')->nullable();
            $table->string('locale', 10)->default('bn');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_voice_submissions');
    }
};

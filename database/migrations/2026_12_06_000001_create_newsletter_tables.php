<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_lists', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('subscription_message')->nullable();
            $table->timestamps();
        });

        Schema::create('newsletter_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('name')->nullable();
            $table->string('lastname')->nullable();
            $table->string('middlename')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('date_of_birth', 30)->nullable();
            $table->string('company_name')->nullable();
            $table->string('industry')->nullable();
            $table->string('department')->nullable();
            $table->string('job_title')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code', 30)->nullable();
            $table->string('lead_source')->nullable();
            $table->string('salary')->nullable();
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->text('tags')->nullable();
            $table->string('email_check', 20)->default('unchecked');
            $table->string('unsubscribe_token', 64)->unique();
            $table->timestamps();
        });

        Schema::create('newsletter_contact_list', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained('newsletter_contacts')->cascadeOnDelete();
            $table->foreignId('list_id')->constrained('newsletter_lists')->cascadeOnDelete();
            $table->string('status', 20)->default('active'); // pending, active
            $table->string('source', 50)->nullable(); // form, import, manual
            $table->unsignedBigInteger('form_id')->nullable();
            $table->string('confirm_token', 64)->nullable()->index();
            $table->timestamp('confirm_sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('consent_ip', 45)->nullable();
            $table->timestamps();

            $table->unique(['contact_id', 'list_id']);
        });

        Schema::create('newsletter_suppressions', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('reason', 30)->default('unsubscribed'); // unsubscribed, bounced, manual
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('newsletter_forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('public_key', 32)->unique();
            $table->string('type', 30)->default('standalone'); // standalone, inline
            $table->string('status', 20)->default('published'); // published, draft
            $table->foreignId('list_id')->nullable()->constrained('newsletter_lists')->nullOnDelete();
            $table->json('fields');
            $table->boolean('double_opt_in')->default(false);
            $table->string('button_text')->nullable();
            $table->text('success_message')->nullable();
            $table->timestamps();
        });

        Schema::create('newsletter_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('manual'); // manual, blog
            $table->string('title');
            $table->string('subject')->nullable();
            $table->string('preheader')->nullable();
            $table->longText('body_html')->nullable();
            $table->string('from_email');
            $table->string('from_name');
            $table->string('reply_to');
            $table->string('status', 20)->default('draft'); // draft, scheduled, running, paused, completed, cancelled
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('newsletter_campaign_list', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $table->foreignId('list_id')->constrained('newsletter_lists')->cascadeOnDelete();

            $table->unique(['campaign_id', 'list_id']);
        });

        Schema::create('newsletter_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('newsletter_contacts')->nullOnDelete();
            $table->string('email');
            $table->string('name')->nullable();
            $table->string('status', 20)->default('queued'); // queued, sending, sent, failed, skipped
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->string('track_token', 64)->unique();
            $table->unsignedInteger('open_count')->default(0);
            $table->timestamp('first_opened_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'email']);
            $table->index(['status', 'next_attempt_at']);
        });

        Schema::create('newsletter_opens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipient_id')->constrained('newsletter_recipients')->cascadeOnDelete();
            $table->timestamp('opened_at')->useCurrent();
        });

        Schema::create('newsletter_guide_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guide_id')->nullable()->unique()->constrained('guides')->nullOnDelete();
            $table->string('slug')->unique();
            $table->foreignId('campaign_id')->nullable()->constrained('newsletter_campaigns')->nullOnDelete();
            $table->string('result', 20)->default('sent'); // sent, held, skipped
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_guide_dispatches');
        Schema::dropIfExists('newsletter_opens');
        Schema::dropIfExists('newsletter_recipients');
        Schema::dropIfExists('newsletter_campaign_list');
        Schema::dropIfExists('newsletter_campaigns');
        Schema::dropIfExists('newsletter_forms');
        Schema::dropIfExists('newsletter_suppressions');
        Schema::dropIfExists('newsletter_contact_list');
        Schema::dropIfExists('newsletter_contacts');
        Schema::dropIfExists('newsletter_lists');
    }
};
